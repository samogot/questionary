<?php
$SECURE['sql_server'] = 'irispsy.mysql.tools';
$SECURE['sql_login'] = 'irispsy_question';
$SECURE['sql_passw'] = 'REDACTED_DB_PASSWORD';
$SECURE['sql_db'] = 'irispsy_question';
$SECURE['recaptcha-secret'] = 'REDACTED_RECAPTCHA_SECRET';

function print_header() {
  ?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Реестрація</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script async src="https://www.googletagmanager.com/gtag/js?id=UA-118775467-1"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'UA-118775467-1');
    </script>
    <script type="text/javascript" src="/android_asset/js/jquery.js"></script>
    <script src="https://www.google.com/recaptcha/api.js"></script>
  </head>
  <body>
    <div class="container pt-3">
      <h1>Registration</h1>
  <?php
}

function print_form() {
  ?>
  <div class="row">
    <div class="col-sm">
      <form action="register_new.php" method="post" id="register-form" novalidate>
        <div class="mb-3">
          <label for="email" class="form-label">Email*</label>
          <input type="email" class="form-control" name="email" id="email" required>
          <div class="invalid-feedback">
             Please enter a valid email
          </div>
        </div>
        <div class="mb-3">
          <label for="name" class="form-label">Name or nickname</label>
          <input type="input" class="form-control" name="name" id="name">
        </div>
        <div class="mb-3">
          <label for="sex" class="form-label">Gender*</label>
          <select class="form-select" name="sex" id="sex" required>
            <option selected value="">Select gender</option>
            <option value="1">Male</option>
            <option value="2">Female</option>
            <option value="3">Other</option>
          </select>
          <div class="invalid-feedback">
           			You must make a choice
	 
          </div>
        </div>
        <div class="mb-3">
          <label for="birth_year" class="form-label">Year of birth*</label>
          <input type="number" class="form-control" name="birth_year" required id="birth_year" min="1900" max="<?php echo date("Y"); ?>" placeholder="PPPP">
          <div class="invalid-feedback">
             Enter a valid year
          </div>
        </div>
        <div class="mb-3">
          <label for="region-select" class="form-label">Area of ​​residence*</label>
          <select class="form-select" name="region" id="region-select" required>
            <option selected value="">Select a region</option>
          </select>
          <div class="invalid-feedback">
             You must make a choice
			 			 
          </div>
        </div>
        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="" id="accept_data">
            <label class="form-check-label" for="accept_data">
			I allow data analysis taking into account affiliation (affiliation to an institution)

            </label>
          </div>
        </div>
        <script type="text/javascript">
          $('#accept_data').change(function() {
            $('.school-hide').toggleClass('d-none')
          });
        </script>
        <div class="mb-3 school-hide d-none">
          <label for="city-select" class="form-label">Settlement</label>
          <select class="form-select" name="city" id="city-select">
            <option selected value="">Select a settlement</option>
          </select>
        </div>
        <div class="mb-3 school-hide d-none">
          <label for="school-select" class="form-label">Affiliation</label>
          <select class="form-select" name="school" id="school-select">
            <option selected value="">Select an educational institution</option>
          </select>
        </div>
        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="" id="accept_elua" required>
            <label class="form-check-label" for="accept_elua">
              I agree to the <a href="register_eula_en.html" target="_blank">the terms</a>*
            </label>
          </div>
          <div class="invalid-feedback">
             	  You must agree
          </div>
        <script>
          function onSubmit(token) {
            const $form = $("#register-form");
            $form.addClass('was-validated')
            if (!$form[0].checkValidity()) {
              return
            }
            $form.submit();
          }
        </script>
        <div class="mb-3">
          <button class="btn btn-primary g-recaptcha" 
            data-sitekey="6LfrqVgqAAAAAK7ILVf7UWYFrDctuT0S98M9eN3Y" 
            data-callback='onSubmit' 
            data-action='submit'>Register</button>
        </div>
      </form>
    </div>
    <div class="col-sm">
            <h3>	INSTRUCTIONS	</h3>
      <p>	This Self-Registration Module is designed to create (automatically generate) a unique personal confidential password code for you to work in the system. The password code is personal regardless of whether you register yourself at your own request or in an organized manner. Remember and save it!	
      <p>	Fill in the main fields on the left	
      <p>	In the name column, write how to address you. This is not necessarily your real name. We will be able to contact you using your e-mail and the specified name in case of technical issues.	
      <h4>	WHAT YOU NEED TO DO TO BE ABLE TO RECEIVE YOUR RESULTS	</h4>
      <p>	If you are taking the test from an institution (educational institution, organization), then select the institution affiliation and select the desired school, higher education institution, etc.). This will provide you with access to the institution's summarized data and you will be able to compare your results with them.	
      <p>	If you will be tested by the organizer, enter the code that this person gave you.	
      <h4>	WHY IS IT NECESSARY	</h4>
      <p>	Registration is necessary to ensure the anonymity of the participant's data when collecting scientific information from your answers. In the event that the participant is sent for research by an organization or organizer, registration allows you to identify yourself as belonging to a certain group of people.	
      <p>	The technical purpose of registration is to obtain a password code.	
      <p>	Functions of the password code. Provides access to: 1) the testing module; 2) viewing your data and the data of the group of all participants in a particular test.	
      <p>	The password code is valid for an indefinitely long period (you can use it as long as this testing system works).	</div>
  </div>
  <?php
}

function print_footer() {
  ?>
    </div>
    <script type="text/javascript" src="/android_asset/schools.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  </body>
</html>
  <?php
}

function print_alert($class, $message) {
  echo "<div class='alert alert-$class' role='alert'>$message</div>";
}

if (!isset($_POST['email'])) {
  print_header();
  print_form();
  print_footer();
  exit();
}

require_once 'vendor/autoload.php';
$recaptcha = new \ReCaptcha\ReCaptcha($SECURE['recaptcha-secret']);
$resp = $recaptcha->verify($_POST['g-recaptcha-response'], $_SERVER[REMOTE_ADDR]);

if (!$resp->isSuccess()) {
  print_header();
  print_form();
  print_alert('danger', 'Помилка ReCaptcha');
  print_footer();
  exit();
}

if (!$_POST['email']) {
  print_header();
  print_form();
  print_alert('danger', 'Email не вказаний');
  print_footer();
  exit();
}

$db = new mysqli($SECURE['sql_server'], $SECURE['sql_login'], $SECURE['sql_passw'], $SECURE['sql_db']);
$db->set_charset('utf8');


$email = $db->escape_string($_POST['email']);
$name = $db->escape_string($_POST['name']);
$birth_year = $db->escape_string($_POST['birth_year']);
$sex = $db->escape_string($_POST['sex']);
$region = $db->escape_string($_POST['region']); 
$city = $db->escape_string($_POST['city']); 
$school = $db->escape_string($_POST['school']); 

$db->query("insert into reg_all set 
      email='$email',
      name='$name',
      birth_year='$birth_year',
      sex='$sex', 
      region='$region', 
      city='$city', 
      school='$school', 
      ip='$_SERVER[REMOTE_ADDR]'");
$insert_id = $db->insert_id;
$result = $db->query("SELECT id_to_code($insert_id);");
$code = $result->fetch_array(MYSQLI_NUM)[0];
$db->query("update reg_all set code='$code' where id='$insert_id'");
$headers  = 'From: noreply@iris-psy.org.ua' . "\r\n";
$headers .= 'Reply-To: iris_psy@ukr.net' . "\r\n";
mail($email,'Registration', "Thank you for registering, your survey code: $code", $headers);

print_header();
print_alert('success', 'Thank you for registering. The survey code has been sent to your email. <a href="android_asset">Продовжити</a>');
print_footer();