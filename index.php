<?php
session_start();
require_once __DIR__ . '/BusinessLogic.php';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
// Help icon next to a form label; the text shows in a bubble when clicked (see transnational.js)
function tip($text, $id = '') {
    return '<span class="tn-tip" role="button" tabindex="0" aria-label="What to enter" aria-expanded="false" data-tip="' . e($text) . '"' . ($id ? ' id="' . e($id) . '"' : '') . '>i</span>';
}
function options(array $list, $placeholder = 'Select') {
    $h = '<option value="">' . e($placeholder) . '</option>';
    foreach ($list as $o) { $h .= '<option value="' . e($o) . '">' . e($o) . '</option>'; }
    return $h;
}

if (empty($_SESSION['tn_csrf'])) { $_SESSION['tn_csrf'] = bin2hex(random_bytes(16)); }

// ---------------------------------------------------------------
// Form handling. The page posts with fetch() and gets JSON back;
// without JavaScript the same POST falls back to redirects.
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = !empty($_POST['ajax']);
    $reply = function (array $data, $fallback) use ($ajax) {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode($data);
        } else {
            header('Location: ' . $fallback);
        }
        exit;
    };

    if (!hash_equals($_SESSION['tn_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $reply(['ok' => false, 'errors' => ['form' => 'Your session expired. Please refresh the page and try again.']], 'index.php');
    }

    try {
        $logic = new BusinessLogic();
    } catch (Exception $ex) {
        $reply(['ok' => false, 'errors' => ['form' => 'We could not save your registration right now. Please try again shortly or message us on WhatsApp.']], 'index.php');
    }

    $action = $_POST['action'] ?? 'register';

    if ($action === 'register') {
        $res = $logic->register($_POST);
        if ($res['ok']) {
            $_SESSION['tn_reg_id'] = $res['id'];
            $reply(['ok' => true, 'ref' => BusinessLogic::refNo($res['id'])], 'confirmationpage.php');
        }
        $reply($res, 'index.php');
    }

    if ($action === 'details' && !empty($_SESSION['tn_reg_id'])) {
        $logic->addDetails((int) $_SESSION['tn_reg_id'], $_POST);
        $reply(['ok' => true, 'redirect' => 'confirmationpage.php'], 'confirmationpage.php');
    }

    $reply(['ok' => true, 'redirect' => 'confirmationpage.php'], 'confirmationpage.php');
}

$programmes = [
    ['title' => 'Germany Ausbildung', 'choose' => BusinessLogic::PROG_AUSBILDUNG, 'desc' => 'Vocational training and practical learning.', 'poster' => 'poster-ausbildung.jpg', 'photo' => 'photo-ausbildung.jpg'],
    ['title' => 'Nursing in Germany', 'choose' => 'Career Opportunities in Germany / Vacancy', 'desc' => 'International recruitment guidance for qualified nurses.', 'poster' => 'poster-nursing.jpg', 'photo' => 'photo-nursing.jpg'],
    ['title' => 'Global Careers in Germany', 'choose' => 'Career Opportunities in Germany / Vacancy', 'desc' => 'Engineering, hospitality and skilled professional opportunities.', 'poster' => 'poster-careers.jpg', 'photo' => 'photo-careers.jpg'],
    ['title' => 'Study Abroad', 'choose' => 'International Higher Education (Study Abroad)', 'desc' => 'University admissions and application guidance.', 'poster' => 'poster-study.jpg', 'photo' => 'photo-study.jpg'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="utf-8">
    <?php include_once __DIR__ . '/analytics.php'; ?>
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="description" content="Start your journey to Germany with TransNational Global: check your eligibility for Ausbildung, nursing, career opportunities and international higher education.">

    <!-- Page Title -->
    <title>TransNational Global | Register Your Interest</title>
    <!-- Favicon -->
    <link href="assets/img/tn/favicon.png" rel="icon" type="image/png">
    <!-- Bundle -->
    <link rel="stylesheet" href="assets/css/bundle.min.css">
    <!-- Plugin Css -->
    <link href="assets/css/LineIcons.min.css" rel="stylesheet">
    <link href="assets/css/jquery.fancybox.min.css" rel="stylesheet">
    <link href="assets/css/owl.carousel.min.css" rel="stylesheet">
    <link href="assets/css/wow.css" rel="stylesheet">
    <!-- Style Sheet -->
    <link href="assets/css/tootik.min.css" rel="stylesheet">
    <link href="assets/css/line-awesome.min.css" rel="stylesheet">
    <link href="assets/css/jquery.pagepiling.css" rel="stylesheet">
    <link href="assets/css/model-window.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- TransNational theme (logo colours) + the three sections -->
    <link href="assets/css/transnational.css?v=22" rel="stylesheet">
</head>

<body data-spy="scroll" data-target=".navbar" data-offset="90">

<!-- START LOADER -->
<div class="loader-bg">
    <div id="container">
        <svg viewBox="0 0 100 100">
            <defs>
                <filter id="shadow">
                    <feDropShadow dx="0" dy="0" stdDeviation="0.5"
                                  flood-color="#FF901F"/>
                </filter>
            </defs>
            <circle id="spinner" style="fill:transparent;stroke:#107800;stroke-width: 8px;stroke-linecap: round;filter:url(#shadow);" cx="50" cy="50" r="45"/>
        </svg>
    </div>
</div>
<!-- END LOADER -->

<!-- START HEADER -->
<?php
include_once('header.php');
?>
<!-- END HEADER -->

<div id="pagepiling">

<!-- ============ SECTION 1: HERO + ELIGIBILITY FORM ============ -->
<section class="section slide1 p-0 pp-scrollable tn-section" id="home-banner">
    <div class="slider-area tn-hero">
        <div class="container-fluid tn-wrap">
            <div class="tn-hero-grid">
                <div class="tn-hero-left">
                    <span class="tn-eyebrow">YOUR JOURNEY BEYOND BORDERS</span>
                    <h1 class="tn-h1"><span class="tn-h1-line">Start Your Journey</span> <span class="tn-h1-line tn-accent">to Germany</span></h1>
                    <p class="tn-hero-lead">Discover your eligibility for international education, vocational training and career opportunities. Complete the form, and our expert counsellors will guide you towards the right opportunity.</p>
                    <div class="tn-poster-frame">
                        <?php foreach ($programmes as $i => $p): ?>
                            <img class="tn-poster<?php echo $i === 0 ? ' is-active' : ''; ?>" src="assets/img/tn/<?php echo e($p['poster']); ?>?v=2"
                                 alt="<?php echo e($p['title']); ?> poster" data-programme="<?php echo e($p['choose']); ?>"
                                 <?php echo $i === 0 ? '' : 'loading="lazy"'; ?>>
                        <?php endforeach; ?>
                    </div>
                    <div class="tn-controls">
                        <button type="button" class="tn-arrow" data-slide="-1" aria-label="Previous poster">&lsaquo;</button>
                        <div class="tn-dots">
                            <?php foreach ($programmes as $i => $p): ?>
                                <button type="button" class="tn-dot<?php echo $i === 0 ? ' is-active' : ''; ?>" data-index="<?php echo $i; ?>" aria-label="<?php echo e($p['title']); ?>"></button>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="tn-arrow" data-slide="1" aria-label="Next poster">&rsaquo;</button>
                    </div>
                </div>

                <div class="tn-form-card" id="lead-form">
                    <h3 class="tn-form-title">Check Your Eligibility</h3>
                    <p class="tn-form-sub" id="tnFormSub">Take the first step towards your global career.</p>

                    <form id="tnForm" method="post" action="index.php" novalidate
                          data-fields-ausbildung='<?php echo e(json_encode(BusinessLogic::FIELDS_AUSBILDUNG)); ?>'
                          data-fields-other='<?php echo e(json_encode(BusinessLogic::FIELDS_OTHER)); ?>'
                          data-prog-others="<?php echo e(BusinessLogic::PROG_OTHERS); ?>" data-prog-ausbildung="<?php echo e(BusinessLogic::PROG_AUSBILDUNG); ?>"
                          data-prog-experience='<?php echo e(json_encode(BusinessLogic::PROG_EXPERIENCE)); ?>'>
                        <input type="hidden" name="csrf" value="<?php echo e($_SESSION['tn_csrf']); ?>">
                        <input type="hidden" name="action" value="register">
                        <div class="tn-alert" id="tnAlert" role="alert" hidden></div>

                        <!-- Step 1: required (+ two optional fields) -->
                        <div class="tn-step" data-step="1">
                            <div class="tn-fields">
                                <label><span class="tn-lbl">Full Name <span class="tn-req">*</span><?php echo tip('Your full name as on your passport or Aadhaar card, e.g. Anu Joseph.'); ?></span><input type="text" name="name" placeholder="Enter your full name" autocomplete="name" maxlength="120" required><small class="tn-err" data-for="name"></small></label>
                                <div class="tn-field">
                                    <span class="tn-lbl"><label for="tnPhone">WhatsApp Number <span class="tn-req">*</span></label><?php echo tip('Choose your country code, then enter your WhatsApp number without the code or a leading 0, e.g. 9012345678 for India. Our counsellor will contact you on this number.'); ?></span>
                                    <div class="tn-phone">
                                        <span class="tn-cc"><span class="tn-cc-val" aria-hidden="true">+91</span><select name="country_code" aria-label="Country code"><?php foreach (BusinessLogic::COUNTRY_CODES as $code => $country): ?><option value="<?php echo e($code); ?>"><?php echo e($country . ' (' . $code . ')'); ?></option><?php endforeach; ?></select></span>
                                        <input type="tel" id="tnPhone" name="phone" placeholder="Enter your mobile number" inputmode="numeric" maxlength="10" autocomplete="tel-national" required>
                                    </div>
                                    <small class="tn-err" data-for="phone"></small>
                                </div>
                                <label><span class="tn-lbl">Age<?php echo tip('Your current age in years. Must be between 15 and 60.'); ?></span><input type="number" name="age" placeholder="Enter your age" min="15" max="60"><small class="tn-err" data-for="age"></small></label>
                                <label><span class="tn-lbl">District of Residence<?php echo tip('The district in the address on your passport. Choose Outside Kerala if your passport address is outside Kerala.'); ?></span><select name="district"><?php echo options(BusinessLogic::DISTRICTS); ?></select><small class="tn-err" data-for="district"></small></label>
                                <label><span class="tn-lbl">Highest Educational<br><span class="tn-nowrap">Qualification<?php echo tip('The highest course you have completed. If you are still studying, choose the last one you finished.'); ?></span></span><select name="qualification"><?php echo options(BusinessLogic::QUALIFICATIONS); ?></select><small class="tn-err" data-for="qualification"></small></label>
                                <label><span class="tn-lbl">Preferred Programme /<br><span class="tn-nowrap">Career Path <span class="tn-req">*</span><?php echo tip('The pathway you want to know about.'); ?></span></span><select name="programme" required><?php echo options(BusinessLogic::PROGRAMMES); ?></select><small class="tn-err" data-for="programme"></small></label>
                                <label class="tn-other" id="tnOther" hidden><span class="tn-lbl">Please specify your course <span class="tn-req">*</span></span><input type="text" name="programme_other" placeholder="Enter the course you are interested in" maxlength="120"><small class="tn-err" data-for="programme_other"></small></label>
                                <label><span class="tn-lbl">Preferred Intake<?php echo tip('Optional. When you would like to start. Choose Flexible if you are open to other intakes.'); ?></span><select name="intake"><?php echo options(BusinessLogic::INTAKES); ?></select><small class="tn-err" data-for="intake"></small></label>
                                <label><span class="tn-lbl">German Language Proficiency<?php echo tip('Optional. Your current German level. Choose Not Started if you have not begun learning yet.'); ?></span><select name="language"><?php echo options(BusinessLogic::GERMAN_LEVELS); ?></select><small class="tn-err" data-for="language"></small></label>
                            </div>
                            <label class="tn-consent"><input type="checkbox" name="consent" value="1" required> <span>I consent to being contacted by TransNational Global regarding my enquiry, eligibility assessment and relevant programme opportunities. <span class="tn-req">*</span></span></label>
                            <small class="tn-err" data-for="consent"></small>
                            <p class="tn-privacy">Your personal information will be handled in accordance with our Privacy Policy.</p>
                            <button type="submit" class="tn-btn tn-btn-block" id="tnSubmit">Check My Eligibility &rarr;</button>
                            <p class="tn-mandatory"><span class="tn-req">*</span> Mandatory field</p>
                        </div>

                        <!-- Step 2: optional, saved to the same registration -->
                        <div class="tn-step" data-step="2" hidden>
                            <div class="tn-fields">
                                <label><span class="tn-lbl">Email<?php echo tip('Optional. We will send programme details and updates here.'); ?></span><input type="email" name="email" autocomplete="email" maxlength="160"><small class="tn-err" data-for="email"></small></label>
                                <label><span class="tn-lbl">Passing year<?php echo tip('The year you completed your highest qualification, e.g. 2024. Still studying? Enter the year you expect to finish.'); ?></span><input type="number" name="passing_year" min="1980" max="<?php echo date('Y') + 5; ?>"><small class="tn-err" data-for="passing_year"></small></label>
                                <label><span class="tn-lbl">Preferred field<?php echo tip('The area you would like to train or work in.'); ?></span><select name="field"><?php echo options(BusinessLogic::FIELDS_OTHER); ?></select></label>
                                <label><span class="tn-lbl"><span id="tnExtraLabel">Academic percentage</span><?php echo tip('Your overall percentage in your highest qualification, e.g. 78.5.', 'tnExtraTip'); ?></span><input type="number" name="extra" min="0" max="100" step="0.1"><small class="tn-err" data-for="extra"></small></label>
                                <label><span class="tn-lbl">Preferred destination<?php echo tip('The country you would like to go to.'); ?></span><select name="country"><?php echo options(BusinessLogic::DESTINATIONS); ?></select></label>
                            </div>
                            <div class="tn-btn-row">
                                <button type="button" class="tn-btn tn-btn-outline" id="tnSkip">Skip</button>
                                <button type="submit" class="tn-btn tn-btn-grow" id="tnFinish">Check My Eligibility &rarr;</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ SECTION 2: PROGRAMMES ============ -->
<section class="section slide4 reviews pp-scrollable tn-section tn-programmes" id="reviews">
    <div class="container-fluid tn-wrap tn-center">
        <span class="tn-eyebrow">EXPLORE. LEARN. GROW.</span>
        <h2 class="tn-h2">Find Your Global Pathway</h2>
        <p class="tn-lead">Four opportunities. One destination for professional guidance.</p>
        <div class="tn-cards">
            <?php foreach ($programmes as $i => $p): ?>
                <article class="tn-card">
                    <img src="assets/img/tn/<?php echo e($p['photo']); ?>" alt="<?php echo e($p['title']); ?>" loading="lazy">
                    <div class="tn-card-body">
                        <span class="tn-eyebrow">0<?php echo $i + 1; ?></span>
                        <h3><?php echo e($p['title']); ?></h3>
                        <p><?php echo e($p['desc']); ?></p>
                        <button type="button" class="tn-card-link" data-choose="<?php echo e($p['choose']); ?>">Explore programme &rarr;</button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="tn-ticks"><span>&#10003; Guided process</span><span>&#10003; Personalised counselling</span><span>&#10003; Career-focused support</span></p>
    </div>
</section>

<!-- ============ SECTION 3: WHY TRANSNATIONAL ============ -->
<section class="section slide5 contact-sec pp-scrollable tn-section tn-why" id="ticket">
    <div class="container-fluid tn-wrap tn-center">
        <span class="tn-eyebrow">WHY TRANSNATIONAL</span>
        <h2 class="tn-h2">Your Journey. <span class="tn-accent">Our Guidance.</span></h2>
        <p class="tn-lead">Professional support for your international education and career journey.</p>
        <div class="tn-benefits">
            <article><b>01</b><h3>Career Guidance</h3><p>Find a pathway aligned with your ambitions.</p></article>
            <article><b>02</b><h3>Eligibility Assessment</h3><p>Understand your preliminary eligibility.</p></article>
            <article><b>03</b><h3>Application Support</h3><p>Get guidance through the application process.</p></article>
            <article><b>04</b><h3>Relocation Guidance</h3><p>Prepare for your next chapter abroad.</p></article>
        </div>
        <h3 class="tn-h3">Speak to our counselling team</h3>
        <div class="tn-btn-row tn-btn-row--center">
            <button type="button" class="tn-btn" data-choose="">Check Your Eligibility &rarr;</button>
        </div>
    </div>
</section>

</div>

<!-- Start Copyright -->
<div class="slider-bottom cursor-light">
    <div class="slider-social side-icons cursor-light"></div>
</div>
<!-- End Copyright -->

<!-- JavaScript -->
<script src="assets/js/bundle.min.js"></script>
<script src="assets/js/wow.min.js"></script>
<!-- Plugin Js -->
<script src="assets/js/jquery.appear.js"></script>
<script src="assets/js/jquery.fancybox.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>
<!-- CUSTOM JS -->
<script src="assets/js/jquery.pagepiling.min.js"></script>
<script src="assets/js/contact_us.js"></script>
<script src="assets/js/script.js"></script>
<script src="assets/js/transnational.js?v=11"></script>
</body>
</html>
