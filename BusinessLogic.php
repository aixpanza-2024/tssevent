<?php
require_once __DIR__ . '/DataAccess.php';

/**
 * Validation and rules for the TransNational registration form.
 * The option lists below are the single source for the form's
 * dropdowns AND the server-side checks, so they can't drift apart.
 */
class BusinessLogic {
    // Lists below follow the client-approved form content (TransNational_Registration_Client_Approval_Updated.pdf)
    const PROGRAMMES = ['Germany Ausbildung', 'Career Opportunities in Germany / Vacancy', 'International Higher Education (Study Abroad)', 'Others'];
    const PROG_OTHERS = 'Others'; // asks the visitor to type their course
    const PROG_AUSBILDUNG = 'Germany Ausbildung';
    // programmes where step 2 asks for work experience instead of academic %
    const PROG_EXPERIENCE = ['Career Opportunities in Germany / Vacancy'];
    const QUALIFICATIONS = ['B.Sc. Nursing', "Bachelor's Degree", 'Class 10 / SSLC', 'Class 12 / Plus Two', 'Diploma', 'GNM Nursing', 'ITI', "Master's Degree", 'Other'];
    const INTAKES = ['March 2027', 'September 2027', 'Flexible / Open to Other Intakes'];
    const DISTRICTS = ['Outside Kerala', 'Alappuzha', 'Ernakulam', 'Idukki', 'Kannur', 'Kasaragod', 'Kollam', 'Kottayam', 'Kozhikode', 'Malappuram', 'Palakkad', 'Pathanamthitta', 'Thiruvananthapuram', 'Thrissur', 'Wayanad'];
    // WhatsApp country code => label shown in the dropdown (India first = default)
    const COUNTRY_CODES = [
        '+91' => 'India', '+971' => 'UAE', '+966' => 'Saudi Arabia', '+974' => 'Qatar', '+968' => 'Oman',
        '+965' => 'Kuwait', '+973' => 'Bahrain', '+49' => 'Germany', '+44' => 'UK', '+1' => 'USA / Canada',
        '+61' => 'Australia', '+64' => 'New Zealand', '+353' => 'Ireland', '+46' => 'Sweden',
        '+65' => 'Singapore', '+60' => 'Malaysia', '+960' => 'Maldives',
    ];
    const FIELDS_AUSBILDUNG = ['Nursing', 'Informatics', 'Mechatronics (Machinery, Robotics & Automation)', 'Hospitality', 'Need Guidance'];
    const FIELDS_OTHER = ['Healthcare', 'Engineering', 'Hospitality', 'IT', 'Other', 'Need Guidance'];
    const GERMAN_LEVELS = ['Not Started', 'Currently Learning', 'A1', 'A2', 'B1', 'B2', 'Above B2'];
    const DESTINATIONS = ['Germany', 'Sweden', 'Other', 'Open to Suggestions'];
    // admin lead status (new registrations start as Pending)
    const STATUSES = ['Pending', 'Contacted', 'Follow Up', 'Confirmed', 'Not Interested', 'Rejected'];
    const REMARK_MAX = 2000;

    private $dataAccess;

    public function __construct() {
        $this->dataAccess = new DataAccess();
    }

    /** "+91 9012345678" from a registration row. */
    public static function phone(array $r) {
        return ($r['country_code'] ?? '+91') . ' ' . $r['whatsapp'];
    }

    /** wa.me link for a registration row (digits only, country code included). */
    public static function waLink(array $r) {
        return 'https://wa.me/' . preg_replace('/\D/', '', ($r['country_code'] ?? '+91') . $r['whatsapp']);
    }

    public static function refNo($id) {
        return sprintf('TN%04d', $id);
    }

    private static function clean($v, $max) {
        $v = trim(preg_replace('/\s+/', ' ', (string) $v));
        return mb_substr($v, 0, $max);
    }

    private static function pick($v, array $allowed) {
        $v = trim((string) $v);
        return in_array($v, $allowed, true) ? $v : null;
    }

    /**
     * Step 1. Returns ['ok' => true, 'id' => ..] or ['ok' => false, 'errors' => [field => message]].
     */
    public function register(array $in) {
        $e = [];
        $name = self::clean($in['name'] ?? '', 120);
        $code = trim((string) ($in['country_code'] ?? '+91'));
        if (!isset(self::COUNTRY_CODES[$code])) { $code = '+91'; }
        $phone = ltrim(preg_replace('/\D/', '', $in['phone'] ?? ''), '0');
        $codeDigits = substr($code, 1);
        if (strlen($phone) > 10 && strpos($phone, $codeDigits) === 0) { $phone = substr($phone, strlen($codeDigits)); } // code typed twice
        // Mandatory: name, WhatsApp number, programme. Everything else is optional.
        $prog = self::pick($in['programme'] ?? '', self::PROGRAMMES);
        $progOther = $prog === self::PROG_OTHERS ? self::clean($in['programme_other'] ?? '', 120) : null;
        $ageRaw = trim((string) ($in['age'] ?? ''));
        $age = $ageRaw === '' ? null : filter_var($ageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 15, 'max_range' => 60]]);
        $qual = self::pick($in['qualification'] ?? '', self::QUALIFICATIONS);   // optional
        $dist = self::pick($in['district'] ?? '', self::DISTRICTS);             // optional
        $intake = self::pick($in['intake'] ?? '', self::INTAKES);               // optional
        $german = self::pick($in['language'] ?? '', self::GERMAN_LEVELS);       // optional
        $consent = empty($in['consent']) ? 0 : 1;                               // mandatory

        if (mb_strlen($name) < 2) { $e['name'] = 'Please enter your full name.'; }
        if ($code === '+91' ? !preg_match('/^[6-9][0-9]{9}$/', $phone) : !preg_match('/^[0-9]{6,14}$/', $phone)) {
            $e['phone'] = $code === '+91' ? 'Enter a valid 10-digit Indian mobile number.' : 'Enter a valid mobile number (6 to 14 digits, without the country code).';
        }
        if (!$prog) { $e['programme'] = 'Please choose a programme.'; }
        if ($prog === self::PROG_OTHERS && mb_strlen($progOther) < 2) { $e['programme_other'] = 'Please enter your course.'; }
        if (!$consent) { $e['consent'] = 'Please tick the consent box to continue.'; }
        if ($age === false) { $e['age'] = 'Age must be between 15 and 60.'; } // only checked when filled in
        if ($e) { return ['ok' => false, 'errors' => $e]; }

        if ($this->dataAccess->whatsappExists($code, $phone)) {
            return ['ok' => false, 'duplicate' => true, 'errors' => ['phone' => 'This WhatsApp number is already registered. Our counselling team will contact you soon.']];
        }

        $id = $this->dataAccess->createRegistration([
            'name' => $name, 'country_code' => $code, 'whatsapp' => $phone, 'age' => $age,
            'qualification' => $qual, 'programme' => $prog, 'programme_other' => $progOther, 'intake' => $intake, 'district' => $dist,
            'german_level' => $german, 'consent' => $consent,
        ]);
        if (!$id) { return ['ok' => false, 'errors' => ['form' => 'Something went wrong. Please try again in a moment.']]; }

        return ['ok' => true, 'id' => $id];
    }

    /** Step 2 (all optional). Only fills in what was sent. */
    public function addDetails($id, array $in) {
        $reg = $this->dataAccess->getRegistration($id);
        if (!$reg) { return false; }
        $fields = $reg['programme'] === self::PROG_AUSBILDUNG ? self::FIELDS_AUSBILDUNG : self::FIELDS_OTHER;
        $email = filter_var(trim($in['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: null;
        $year = filter_var($in['passing_year'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1980, 'max_range' => (int) date('Y') + 5]]) ?: null;
        $extra = filter_var($in['extra'] ?? '', FILTER_VALIDATE_FLOAT);
        $extra = ($extra === false || $extra < 0 || $extra > 100) ? null : (string) $extra;
        return $this->dataAccess->addDetails($id, [
            'email' => $email ? mb_substr($email, 0, 160) : null,
            'passing_year' => $year,
            'preferred_field' => self::pick($in['field'] ?? '', $fields),
            'experience_or_score' => $extra,
            'destination' => self::pick($in['country'] ?? '', self::DESTINATIONS),
        ]);
    }

    public function getRegistration($id) {
        return $this->dataAccess->getRegistration($id);
    }

    // ---------------- admin panel ----------------

    public static function adminFilters(array $get) {
        return [
            'q' => mb_substr(trim($get['q'] ?? ''), 0, 60),
            'programme' => self::pick($get['programme'] ?? '', self::PROGRAMMES) ?? '',
            'district' => self::pick($get['district'] ?? '', self::DISTRICTS) ?? '',
            'qualification' => self::pick($get['qualification'] ?? '', self::QUALIFICATIONS) ?? '',
            'status' => self::pick($get['status'] ?? '', self::STATUSES) ?? '',
        ];
    }

    /** Admin: update a lead's status and remark. Returns true, or an error message. */
    public function updateLead($id, array $in) {
        $status = self::pick($in['status'] ?? '', self::STATUSES);
        if (!$status) { return 'Please choose a valid status.'; }
        if (!$this->dataAccess->getRegistration((int) $id)) { return 'That registration no longer exists.'; }
        // keep line breaks, drop other control characters
        $remark = trim(preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", (string) ($in['remark'] ?? ''))));
        $remark = $remark === '' ? null : mb_substr($remark, 0, self::REMARK_MAX);
        return $this->dataAccess->updateLead((int) $id, $status, $remark) ? true : 'Could not save. Please try again.';
    }

    public function fetchRegistrations(array $filters, $page = 1, $perPage = 20) {
        $total = $this->dataAccess->countRegistrations($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $page), $pages);
        return [
            'rows' => $this->dataAccess->listRegistrations($filters, $perPage, ($page - 1) * $perPage),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'stats' => $this->dataAccess->stats(),
        ];
    }

    public function exportToCSV(array $filters) {
        $out = [[
            'Ref No', 'Registered On', 'Name', 'WhatsApp', 'Age', 'Qualification', 'Programme', 'Other Course', 'Preferred Intake', 'District',
            'German Level', 'Email', 'Passing Year', 'Preferred Field', 'Experience (yrs) / Score (%)', 'Destination',
            'Status', 'Remark', 'Status Updated',
        ]];
        foreach ($this->dataAccess->exportRegistrations($filters) as $r) {
            $row = [
                self::refNo($r['id']), $r['created_at'], $r['name'], '(' . ($r['country_code'] ?? '+91') . ') ' . $r['whatsapp'], $r['age'], $r['qualification'],
                $r['programme'], $r['programme_other'] ?? '', $r['intake'], $r['district'], $r['german_level'], $r['email'], $r['passing_year'],
                $r['preferred_field'], $r['experience_or_score'], $r['destination'],
                $r['status'] ?? 'Pending', $r['remark'] ?? '', $r['status_updated_at'] ?? '',
            ];
            // stop spreadsheet apps treating a value as a formula
            $out[] = array_map(function ($v) {
                $v = (string) $v;
                return ($v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v;
            }, $row);
        }
        return $out;
    }
}
