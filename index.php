<?php
/**
 * Product Feedback Form
 * Clean card layout with product images. Saves to MySQL via db.php,
 * falling back to a local CSV if the database isn't reachable.
 */

session_start();
require_once __DIR__ . '/db.php';

$errors = [];
$success = false;
$old = [
    'name' => '',
    'email' => '',
    'product' => 'Website',
    'category' => 'General',
    'rating' => '',
    'message' => '',
    'recommend' => '',
];

// Products shown as image cards — edit freely to match your real catalog.
$products = [
    'Website'    => 'https://picsum.photos/seed/website/300/200',
    'Mobile App' => 'https://picsum.photos/seed/mobileapp/300/200',
    'Support'    => 'https://picsum.photos/seed/support/300/200',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- Collect + sanitize ----
    $old['name']      = trim($_POST['name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['product']   = trim($_POST['product'] ?? '');
    $old['category']  = trim($_POST['category'] ?? 'General');
    $old['rating']    = trim($_POST['rating'] ?? '');
    $old['message']   = trim($_POST['message'] ?? '');
    $old['recommend'] = trim($_POST['recommend'] ?? '');

    // ---- Validate ----
    if ($old['name'] === '') {
        $errors['name'] = 'Please enter your name.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!array_key_exists($old['product'], $products)) {
        $errors['product'] = 'Please choose a product.';
    }
    if ($old['rating'] === '' || !in_array($old['rating'], ['1', '2', '3', '4', '5'], true)) {
        $errors['rating'] = 'Please choose a rating from 1 to 5.';
    }
    if ($old['message'] === '') {
        $errors['message'] = 'Please share a few words of feedback.';
    } elseif (mb_strlen($old['message']) > 1000) {
        $errors['message'] = 'Please keep feedback under 1000 characters.';
    }
    if (!in_array($old['recommend'], ['yes', 'no', 'maybe'], true)) {
        $errors['recommend'] = 'Please let us know if you would recommend us.';
    }

    // ---- Store ----
    if (empty($errors)) {
        try {
            // Primary: save to the database.
            $success = saveFeedback($old);
            if (!$success) {
                throw new RuntimeException('Insert returned false.');
            }
        } catch (Throwable $e) {
            // Fallback: append to a local CSV so no feedback is lost if the
            // database is unreachable (e.g. db.php not yet configured).
            $row = [
                date('Y-m-d H:i:s'),
                $old['name'],
                $old['email'],
                $old['product'],
                $old['category'],
                $old['rating'],
                $old['recommend'],
                str_replace(["\r", "\n"], ' ', $old['message']),
            ];

            $file = __DIR__ . '/feedback_submissions.csv';
            $isNew = !file_exists($file);
            $fp = fopen($file, 'a');
            if ($fp) {
                if ($isNew) {
                    fputcsv($fp, ['submitted_at', 'name', 'email', 'product', 'category', 'rating', 'recommend', 'message']);
                }
                fputcsv($fp, $row);
                fclose($fp);
                $success = true;
            } else {
                $errors['_general'] = 'Something went wrong saving your feedback. Please try again.';
            }
        }

        if ($success) {
            $old = ['name' => '', 'email' => '', 'product' => 'Website', 'category' => 'General', 'rating' => '', 'message' => '', 'recommend' => ''];
        }
    }
}

function h($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Product Feedback</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{
    --primary:#4F46E5;
    --primary-dark:#3730A3;
    --accent:#F59E0B;
    --bg:#F4F5FA;
    --card:#FFFFFF;
    --text:#1F2333;
    --muted:#6B7280;
    --border:#E4E6F0;
    --ok:#16A34A;
    --error:#DC2626;
  }
  *{box-sizing:border-box;}
  body{
    margin:0;
    font-family:'Inter', sans-serif;
    background:var(--bg);
    color:var(--text);
    padding:40px 20px 70px;
  }
  .wrap{max-width:820px; margin:0 auto;}

  /* Hero */
  .hero{
    position:relative;
    border-radius:18px;
    overflow:hidden;
    margin-bottom:28px;
    height:220px;
  }
  .hero img{
    width:100%; height:100%; object-fit:cover; display:block;
    filter:brightness(0.55);
  }
  .hero-text{
    position:absolute; inset:0;
    display:flex; flex-direction:column; justify-content:center;
    padding:0 40px;
    color:#fff;
  }
  .hero-text .eyebrow{
    text-transform:uppercase;
    letter-spacing:0.14em;
    font-size:12px;
    color:var(--accent);
    font-weight:600;
    margin-bottom:8px;
  }
  .hero-text h1{
    font-family:'Poppins', sans-serif;
    font-size:clamp(24px, 4vw, 34px);
    margin:0 0 8px;
  }
  .hero-text p{
    margin:0;
    font-size:14.5px;
    max-width:440px;
    color:#E7E8F5;
    line-height:1.5;
  }

  /* Card */
  .card{
    background:var(--card);
    border-radius:16px;
    box-shadow:0 10px 30px rgba(31,35,51,0.06);
    border:1px solid var(--border);
    padding:34px 38px;
  }
  @media (max-width:600px){ .card{padding:26px 20px;} }

  .card h2{
    font-family:'Poppins', sans-serif;
    font-size:21px;
    margin:0 0 4px;
  }
  .card .lead{
    color:var(--muted);
    font-size:14px;
    margin:0 0 26px;
  }

  /* Product image picker */
  .field{margin-bottom:22px;}
  .field > label{
    display:block;
    font-size:13px;
    font-weight:600;
    color:var(--text);
    margin-bottom:10px;
  }

  .product-grid{
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:14px;
  }
  @media (max-width:520px){ .product-grid{grid-template-columns:1fr 1fr;} }

  .product-grid input{display:none;}
  .product-card{
    border:2px solid var(--border);
    border-radius:12px;
    overflow:hidden;
    cursor:pointer;
    transition:border-color .15s ease, transform .12s ease;
    background:#fff;
  }
  .product-card:hover{transform:translateY(-2px);}
  .product-card img{
    width:100%; height:88px; object-fit:cover; display:block;
  }
  .product-card .name{
    padding:8px 10px;
    font-size:13px;
    font-weight:500;
    text-align:center;
    color:var(--muted);
  }
  .product-grid input:checked + .product-card{
    border-color:var(--primary);
  }
  .product-grid input:checked + .product-card .name{
    color:var(--primary);
    font-weight:600;
  }

  .row{display:grid; grid-template-columns:1fr 1fr; gap:18px;}
  @media (max-width:560px){ .row{grid-template-columns:1fr;} }

  .field input[type=text],
  .field input[type=email],
  .field select,
  .field textarea{
    width:100%;
    font-family:'Inter', sans-serif;
    font-size:14.5px;
    padding:11px 13px;
    border:1.5px solid var(--border);
    border-radius:9px;
    background:#FAFAFC;
    color:var(--text);
    outline:none;
    transition:border-color .15s ease, box-shadow .15s ease;
  }
  .field input:focus,
  .field select:focus,
  .field textarea:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(79,70,229,0.12);
    background:#fff;
  }
  .field textarea{resize:vertical; min-height:100px;}
  .err{color:var(--error); font-size:12.5px; margin-top:6px;}
  .field.has-error input,
  .field.has-error textarea,
  .field.has-error select{border-color:var(--error);}
  .field.has-error .product-grid .product-card{border-color:var(--error);}

  /* Star rating */
  .stars{display:flex; gap:6px;}
  .stars input{display:none;}
  .stars label{
    width:40px; height:40px;
    border:1.5px solid var(--border);
    border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer;
    font-size:17px;
    color:#B4B8C6;
    transition:all .12s ease;
  }
  .stars input:checked + label{
    border-color:var(--accent);
    background:rgba(245,158,11,0.1);
    color:var(--accent);
  }

  .pills{display:flex; gap:10px; flex-wrap:wrap;}
  .pills input{display:none;}
  .pills label{
    padding:9px 18px;
    border:1.5px solid var(--border);
    border-radius:999px;
    font-size:13.5px;
    cursor:pointer;
    color:var(--muted);
    transition:all .12s ease;
  }
  .pills input:checked + label{
    background:var(--primary);
    border-color:var(--primary);
    color:#fff;
  }

  .submit-row{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-top:8px;
    gap:16px;
    flex-wrap:wrap;
  }
  button.send{
    background:var(--primary);
    color:#fff;
    border:none;
    padding:13px 28px;
    border-radius:10px;
    font-family:'Inter', sans-serif;
    font-weight:600;
    font-size:14.5px;
    cursor:pointer;
    box-shadow:0 8px 18px rgba(79,70,229,0.3);
    transition:transform .12s ease, background .12s ease;
  }
  button.send:hover{background:var(--primary-dark); transform:translateY(-1px);}
  .fine{font-size:12px; color:var(--muted);}

  .general-err{
    background:rgba(220,38,38,0.08);
    border:1px solid rgba(220,38,38,0.3);
    color:var(--error);
    padding:12px 14px;
    border-radius:9px;
    font-size:13.5px;
    margin-bottom:20px;
  }

  /* Success state */
  .success-card{text-align:center; padding:30px 10px 10px;}
  .success-card .icon{
    width:64px; height:64px;
    border-radius:50%;
    background:rgba(22,163,74,0.1);
    color:var(--ok);
    display:flex; align-items:center; justify-content:center;
    margin:0 auto 18px;
  }
  .success-card h2{font-size:21px; margin:0 0 8px;}
  .success-card p{color:var(--muted); font-size:14.5px; max-width:380px; margin:0 auto 22px;}
  .success-card a{
    display:inline-block;
    color:var(--primary);
    font-weight:600;
    text-decoration:none;
    font-size:14px;
  }
  .success-card a:hover{text-decoration:underline;}
</style>
</head>
<body>
<div class="wrap">

  <div class="hero">
    <img src="https://picsum.photos/seed/feedbackhero/900/400" alt="Team collaborating on product feedback">
    <div class="hero-text">
      <div class="eyebrow">We're listening</div>
      <h1>Tell us what you think</h1>
      <p>Your feedback directly shapes what we build and fix next. It takes less than a minute.</p>
    </div>
  </div>

  <div class="card">
    <?php if ($success): ?>

      <div class="success-card">
        <div class="icon">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none">
            <path d="M4 12.5L9.5 18L20 6" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <h2>Thank you for your feedback!</h2>
        <p>We've received your submission and will use it to improve our product.</p>
        <a href="<?php echo h($_SERVER['PHP_SELF']); ?>">Submit another response</a>
      </div>

    <?php else: ?>

      <h2>Share your feedback</h2>
      <p class="lead">Fields marked * are required.</p>

      <?php if (!empty($errors['_general'])): ?>
        <div class="general-err"><?php echo h($errors['_general']); ?></div>
      <?php endif; ?>

      <form method="post" action="<?php echo h($_SERVER['PHP_SELF']); ?>" novalidate>

        <div class="field <?php echo isset($errors['product']) ? 'has-error' : ''; ?>">
          <label>Which product are you reviewing? *</label>
          <div class="product-grid">
            <?php foreach ($products as $name => $img): ?>
              <?php $id = 'product_' . preg_replace('/\W+/', '', $name); ?>
              <input type="radio" id="<?php echo $id; ?>" name="product" value="<?php echo h($name); ?>" <?php echo ($old['product'] === $name) ? 'checked' : ''; ?>>
              <label for="<?php echo $id; ?>" class="product-card">
                <img src="<?php echo h($img); ?>" alt="<?php echo h($name); ?>">
                <div class="name"><?php echo h($name); ?></div>
              </label>
            <?php endforeach; ?>
          </div>
          <?php if (isset($errors['product'])): ?><div class="err"><?php echo h($errors['product']); ?></div><?php endif; ?>
        </div>

        <div class="row">
          <div class="field <?php echo isset($errors['name']) ? 'has-error' : ''; ?>">
            <label for="name">Your name *</label>
            <input type="text" id="name" name="name" value="<?php echo h($old['name']); ?>" placeholder="Jordan Lee">
            <?php if (isset($errors['name'])): ?><div class="err"><?php echo h($errors['name']); ?></div><?php endif; ?>
          </div>
          <div class="field <?php echo isset($errors['email']) ? 'has-error' : ''; ?>">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" value="<?php echo h($old['email']); ?>" placeholder="you@example.com">
            <?php if (isset($errors['email'])): ?><div class="err"><?php echo h($errors['email']); ?></div><?php endif; ?>
          </div>
        </div>

        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category">
            <?php
            $cats = ['General', 'Bug report', 'Feature request', 'Usability', 'Pricing', 'Support experience'];
            foreach ($cats as $c) {
                $sel = ($old['category'] === $c) ? 'selected' : '';
                echo '<option value="' . h($c) . '" ' . $sel . '>' . h($c) . '</option>';
            }
            ?>
          </select>
        </div>

        <div class="field <?php echo isset($errors['rating']) ? 'has-error' : ''; ?>">
          <label>Overall rating *</label>
          <div class="stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" <?php echo ($old['rating'] === (string)$i) ? 'checked' : ''; ?>>
              <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> star<?php echo $i>1?'s':''; ?>">★<?php echo $i; ?></label>
            <?php endfor; ?>
          </div>
          <?php if (isset($errors['rating'])): ?><div class="err"><?php echo h($errors['rating']); ?></div><?php endif; ?>
        </div>

        <div class="field <?php echo isset($errors['recommend']) ? 'has-error' : ''; ?>">
          <label>Would you recommend us? *</label>
          <div class="pills">
            <?php
            $opts = ['yes' => 'Yes', 'maybe' => 'Maybe', 'no' => 'No'];
            foreach ($opts as $val => $lbl):
                $checked = ($old['recommend'] === $val) ? 'checked' : '';
            ?>
              <input type="radio" id="rec_<?php echo $val; ?>" name="recommend" value="<?php echo $val; ?>" <?php echo $checked; ?>>
              <label for="rec_<?php echo $val; ?>"><?php echo $lbl; ?></label>
            <?php endforeach; ?>
          </div>
          <?php if (isset($errors['recommend'])): ?><div class="err"><?php echo h($errors['recommend']); ?></div><?php endif; ?>
        </div>

        <div class="field <?php echo isset($errors['message']) ? 'has-error' : ''; ?>">
          <label for="message">Your message *</label>
          <textarea id="message" name="message" placeholder="What worked, what didn't, what you wish existed..."><?php echo h($old['message']); ?></textarea>
          <?php if (isset($errors['message'])): ?><div class="err"><?php echo h($errors['message']); ?></div><?php endif; ?>
        </div>

        <div class="submit-row">
          <button type="submit" class="send">Submit Feedback</button>
          <span class="fine">We never share your email.</span>
        </div>
      </form>

    <?php endif; ?>
  </div>
</div>
</body>
</html>
