<?php
require_once __DIR__ . '/DataAccess.php';

/**
 * Validation and rules for the TransNational registration form.
 * The option lists below are the single source for the form's
 * dropdowns AND the server-side checks, so they can't drift apart.
 */
class BusinessLogic {
    const PROGRAMMES = ['Germany Ausbildung', 'Nursing in Germany', 'Global Careers in Germany', 'Study Abroad', 'Need Career Guidance'];
    const QUALIFICATIONS = ['Class 10', 'Plus Two', 'ITI', 'Diploma', 'GNM', 'BSc Nursing', "Bachelor's Degree", "Master's Degree", 'Other'];
    const DISTRICTS = ['Thiruvananthapuram', 'Kollam', 'Pathanamthitta', 'Alappuzha', 'Kottayam', 'Idukki', 'Ernakulam', 'Thrissur', 'Palakkad', 'Malappuram', 'Kozhikode', 'Wayanad', 'Kannur', 'Kasaragod', 'Outside Kerala'];
    const FIELDS_AUSBILDUNG = ['Nursing', 'Informatics', 'Mechatronics (Machinery, Robotics & Automation)', 'Hospitality', 'Need Guidance'];
    const FIELDS_OTHER = ['Healthcare', 'Engineering', 'Hospitality', 'IT', 'Other', 'Need Guidance'];
    const GERMAN_LEVELS = ['Not Started', 'Currently Learning', 'A1', 'A2', 'B1', 'B2', 'C1', 'Not Applicable'];
    const DESTINATIONS = ['Germany', 'Sweden', 'Other', 'Open to Suggestions'];
    const TIMELINES = ['Immediately', '3–6 Months', '6–12 Months', 'Just Exploring'];

    private $dataAccess;

    public function __construct() {
        $this->dataAccess = new DataAccess();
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
        $phone = preg_replace('/\D/', '', $in['phone'] ?? '');
        if (strlen($phone) === 12 && substr($phone, 0, 2) === '91') { $phone = substr($phone, 2); }
        $age = filter_var($in['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 15, 'max_range' => 60]]);
        $qual = self::pick($in['qualification'] ?? '', self::QUALIFICATIONS);
        $prog = self::pick($in['programme'] ?? '', self::PROGRAMMES);
        $dist = self::pick($in['district'] ?? '', self::DISTRICTS);

        if (mb_strlen($name) < 2) { $e['name'] = 'Please enter your full name.'; }
        if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) { $e['phone'] = 'Enter a valid 10-digit Indian mobile number.'; }
        if ($age === false) { $e['age'] = 'Age must be between 15 and 60.'; }
        if (!$qual) { $e['qualification'] = 'Please choose your qualification.'; }
        if (!$prog) { $e['programme'] = 'Please choose a programme.'; }
        if (!$dist) { $e['district'] = 'Please choose your district.'; }
        if (empty($in['consent'])) { $e['consent'] = 'Please agree to be contacted.'; }
        if ($e) { return ['ok' => false, 'errors' => $e]; }

        if ($this->dataAccess->whatsappExists($phone)) {
            return ['ok' => false, 'duplicate' => true, 'errors' => ['phone' => 'This WhatsApp number is already registered. Our counselling team will contact you soon.']];
        }

        $id = $this->dataAccess->createRegistration([
            'name' => $name, 'whatsapp' => $phone, 'age' => $age,
            'qualification' => $qual, 'programme' => $prog, 'district' => $dist,
        ]);
        if (!$id) { return ['ok' => false, 'errors' => ['form' => 'Something went wrong. Please try again in a moment.']]; }

        $this->sendWhatsApp($phone, $name, $prog, self::refNo($id));
        return ['ok' => true, 'id' => $id];
    }

    /** Step 2 (all optional). Only fills in what was sent. */
    public function addDetails($id, array $in) {
        $reg = $this->dataAccess->getRegistration($id);
        if (!$reg) { return false; }
        $fields = $reg['programme'] === 'Germany Ausbildung' ? self::FIELDS_AUSBILDUNG : self::FIELDS_OTHER;
        $email = filter_var(trim($in['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: null;
        $year = filter_var($in['passing_year'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1980, 'max_range' => (int) date('Y') + 5]]) ?: null;
        $extra = filter_var($in['extra'] ?? '', FILTER_VALIDATE_FLOAT);
        $extra = ($extra === false || $extra < 0 || $extra > 100) ? null : (string) $extra;
        return $this->dataAccess->addDetails($id, [
            'email' => $email ? mb_substr($email, 0, 160) : null,
            'passing_year' => $year,
            'preferred_field' => self::pick($in['field'] ?? '', $fields),
            'german_level' => self::pick($in['language'] ?? '', self::GERMAN_LEVELS),
            'experience_or_score' => $extra,
            'destination' => self::pick($in['country'] ?? '', self::DESTINATIONS),
            'timeline' => self::pick($in['timeline'] ?? '', self::TIMELINES),
        ]);
    }

    public function getRegistration($id) {
        return $this->dataAccess->getRegistration($id);
    }

    /** WhatsApp confirmation through Meta. Skipped until TN_WA_TEMPLATE is set in config.php. */
    private function sendWhatsApp($phone, $name, $programme, $ref) {
        if (!defined('TN_WA_TEMPLATE') || TN_WA_TEMPLATE === '' || !defined('META_WHATSAPP_TOKEN')) { return; }
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => '91' . $phone,
            'type' => 'template',
            'template' => [
                'name' => TN_WA_TEMPLATE,
                'language' => ['code' => 'en'],
                'components' => [[
                    'type' => 'body',
                    'parameters' => [
                        ['type' => 'text', 'parameter_name' => 'name', 'text' => mb_substr($name, 0, 30)],
                        ['type' => 'text', 'parameter_name' => 'programme', 'text' => $programme],
                        ['type' => 'text', 'parameter_name' => 'refno', 'text' => $ref],
                    ],
                ]],
            ],
        ];
        $ch = curl_init('https://graph.facebook.com/v25.0/' . TN_WA_PHONE_ID . '/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . META_WHATSAPP_TOKEN, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
        ]);
        $resp = curl_exec($ch);
        $err = curl_errno($ch) ? curl_error($ch) : '';
        curl_close($ch);
        $data = json_decode((string) $resp, true);
        $status = $err ?: ($data['messages'][0]['message_status'] ?? (isset($data['error']) ? 'ERROR: ' . $data['error']['message'] : 'sent'));
        file_put_contents(__DIR__ . '/whatsapp_log.txt', date('Y-m-d H:i:s') . " | $ref | To: $phone | Status: $status" . PHP_EOL, FILE_APPEND);
    }

    // ---------------- admin panel ----------------

    public static function adminFilters(array $get) {
        return [
            'q' => mb_substr(trim($get['q'] ?? ''), 0, 60),
            'programme' => self::pick($get['programme'] ?? '', self::PROGRAMMES) ?? '',
            'district' => self::pick($get['district'] ?? '', self::DISTRICTS) ?? '',
            'qualification' => self::pick($get['qualification'] ?? '', self::QUALIFICATIONS) ?? '',
        ];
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
            'Ref No', 'Registered On', 'Name', 'WhatsApp', 'Age', 'Qualification', 'Programme', 'District',
            'Email', 'Passing Year', 'Preferred Field', 'German Level', 'Experience (yrs) / Score (%)', 'Destination', 'Timeline',
        ]];
        foreach ($this->dataAccess->exportRegistrations($filters) as $r) {
            $row = [
                self::refNo($r['id']), $r['created_at'], $r['name'], $r['whatsapp'], $r['age'], $r['qualification'],
                $r['programme'], $r['district'], $r['email'], $r['passing_year'], $r['preferred_field'],
                $r['german_level'], $r['experience_or_score'], $r['destination'], $r['timeline'],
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
