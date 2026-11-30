<?php
session_start();
require_once __DIR__ . '/BusinessLogic.php';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

// The registration that was just made in this browser session (if any)
$reg = null;
if (!empty($_SESSION['tn_reg_id'])) {
    try {
        $reg = (new BusinessLogic())->getRegistration((int) $_SESSION['tn_reg_id']);
    } catch (Exception $ex) {
        $reg = null;
    }
}
$firstName = $reg ? explode(' ', trim($reg['name']))[0] : '';
$ref = $reg ? BusinessLogic::refNo($reg['id']) : '';
$maskedPhone = $reg ? '+91 ' . str_repeat('•', 6) . substr($reg['whatsapp'], -4) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="robots" content="noindex">

    <!-- Page Title -->
    <title>Registration Received | TransNational Global</title>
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
    <link href="assets/css/transnational.css?v=13" rel="stylesheet">
    <style>
        /* Section scrolls inside pagepiling; card is centred with auto margins so tall content never gets clipped */
        .pp-section.tn-success { background: url("assets/img/reviews_bg.jpg") center / cover no-repeat, #fff !important; height: 100vh !important; overflow-y: auto !important; overflow-x: hidden; -webkit-overflow-scrolling: touch; display: flex; flex-direction: column; }
        .tn-success .tn-wrap { margin: auto 0; width: 100%; padding-top: 40px; padding-bottom: 60px; }
        .tn-success-card { max-width: 680px; margin: 0 auto; background: #fff; border: 1px solid var(--tn-line); border-top: 4px solid var(--tn-orange); border-radius: 16px; padding: 40px 36px; box-shadow: 0 14px 45px rgba(23, 50, 28, .08); text-align: center; }
        .tn-success-logo { width: 96px; height: 96px; margin: 0 auto 14px; display: block; }
        .tn-check { width: 64px; height: 64px; border-radius: 50%; background: var(--tn-green); color: #fff; display: grid; place-items: center; margin: 0 auto 18px; font-size: 32px; line-height: 1; box-shadow: 0 0 0 8px var(--tn-green-tint); animation: tnPop .5s ease-out both; }
        @keyframes tnPop { from { transform: scale(.4); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .tn-ref { display: inline-block; margin: 14px 0 4px; padding: 8px 18px; border-radius: 999px; background: var(--tn-green-tint); color: var(--tn-green-dark); font-weight: 700; letter-spacing: 1px; font-size: 15px; }
        .tn-next { text-align: left; margin: 26px 0 6px; padding: 0; counter-reset: s; }
        .tn-next li { list-style: none; position: relative; padding: 0 0 14px 44px; color: var(--tn-muted); font-size: 15px; line-height: 1.6; }
        .tn-next li::before { counter-increment: s; content: counter(s); position: absolute; left: 0; top: -2px; width: 30px; height: 30px; border-radius: 50%; background: var(--tn-orange); color: #fff; font-weight: 800; display: grid; place-items: center; font-size: 14px; }
        .tn-next strong { color: var(--tn-ink); }
        .tn-note { font-size: 13px; color: var(--tn-muted); margin-top: 18px !important; }
        @media (max-width: 767.98px) {
            .pp-section.tn-success { height: auto !important; min-height: 100vh; overflow: visible !important; }
            .tn-success .tn-wrap { padding-top: 24px; padding-bottom: 40px; }
            .tn-success-card { padding: 30px 20px; }
        }
    </style>
</head>

<body data-spy="scroll" data-target=".navbar" data-offset="90">

<!-- START LOADER -->
<div class="loader-bg">
    <div id="container">
        <svg viewBox="0 0 100 100">
            <defs>
                <filter id="shadow">
                    <feDropShadow dx="0" dy="0" stdDeviation="0.5" flood-color="#FF901F"/>
                </filter>
            </defs>
            <circle id="spinner" style="fill:transparent;stroke:#107800;stroke-width: 8px;stroke-linecap: round;filter:url(#shadow);" cx="50" cy="50" r="45"/>
        </svg>
    </div>
</div>
<!-- END LOADER -->

<!-- START HEADER -->
<?php
include_once('header2.php');
?>
<!-- END HEADER -->

<div id="pagepiling">

<section class="section slide4 reviews pp-scrollable tn-section tn-success" id="reviews">
    <div class="container-fluid tn-wrap">
        <div class="tn-success-card">
            <img class="tn-success-logo" src="assets/img/tn/logo-240.png" alt="TransNational Global Support Services LLC">
            <div class="tn-check" aria-hidden="true">&#10003;</div>
            <span class="tn-eyebrow">REGISTRATION RECEIVED</span>
            <?php if ($reg): ?>
                <h1 class="tn-h2">Thank you, <?php echo e($firstName); ?>!</h1>
                <p class="tn-lead">Your interest in <strong><?php echo e($reg['programme']); ?></strong> has been registered with TransNational Global.</p>
                <span class="tn-ref">Reference: <?php echo e($ref); ?></span>
            <?php else: ?>
                <h1 class="tn-h2">Thank you for registering!</h1>
                <p class="tn-lead">Your interest has been registered with TransNational Global.</p>
            <?php endif; ?>

            <ol class="tn-next">
                <li><strong>We review your details.</strong> A counsellor looks at your qualification and the programme you chose.</li>
                <li><strong>We contact you on WhatsApp</strong><?php echo $reg ? ' at ' . e($maskedPhone) : ''; ?>, usually within 1&ndash;2 working days.</li>
                <li><strong>Free eligibility guidance.</strong> We talk you through your options, requirements and next steps.</li>
            </ol>

            <div class="tn-btn-row tn-btn-row--center">
                <a class="tn-btn" href="<?php echo e(TN_WHATSAPP_LINK); ?><?php echo $ref ? '?text=' . rawurlencode('Hi, I just registered on the TransNational website. My reference is ' . $ref . '.') : ''; ?>" target="_blank" rel="noopener">Chat with us on WhatsApp &nearr;</a>
                <a class="tn-btn tn-btn-outline" href="index.php">Back to home</a>
            </div>
            <p class="tn-note">Please keep your reference number handy when you speak to our team. Counselling team: <?php echo e(TN_WHATSAPP_DISPLAY); ?></p>
        </div>
    </div>
</section>

</div>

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
<script src="assets/js/transnational.js?v=5"></script>
</body>
</html>
