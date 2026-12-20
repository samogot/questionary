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
    <title>Rejestracja</title>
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
      <h1>Rejestracja</h1>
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
             Proszę wpisać prawidłowy email
          </div>
        </div>
        <div class="mb-3">
          <label for="name" class="form-label">Imię lub pseudonim</label>
          <input type="input" class="form-control" name="name" id="name">
        </div>
        <div class="mb-3">
          <label for="sex" class="form-label">Seks*</label>
          <select class="form-select" name="sex" id="sex" required>
            <option selected value="">Wybierz płeć</option>
            <option value="1">mężczyzna</option>
            <option value="2">kobieta</option>
            <option value="3">inna</option>
	
	

	
          </select>
          <div class="invalid-feedback">
              Musisz dokonać wyboru.	
          </div>
        </div>
        <div class="mb-3">
          <label for="birth_year" class="form-label">Rok urodzenia*</label>
          <input type="number" class="form-control" name="birth_year" required id="birth_year" min="1900" max="<?php echo date("Y"); ?>" placeholder="PPPP">
          <div class="invalid-feedback">
			 Wprowadź prawidłowy rok

          </div>
        </div>
		<input type="hidden" name="region" value="26" />
		<input type="hidden" name="city" value="9999" />
		<input type="hidden" name="school" value="9999" />
        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="" id="accept_elua" required>
            <label class="form-check-label" for="accept_elua">
              Wyrażam zgodę na <a href="register_eula_pl.html" target="_blank">regulamin</a>*
            </label>
          </div>		  
          <div class="invalid-feedback">
             	  Musisz się zgodzić.
          </div>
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
            data-action='submit'>Rejestr</button>
        </div>
      </form>
    </div>
	
    <div class="col-sm">
      <h3>	INSTRUKCJA	</h3>
      <p>	Moduł samodzielnej rejestracji ma na celu utworzenie (automatyczne wygenerowanie) unikalnego, osobistego, poufnego hasła, które umożliwi Ci pracę w systemie. Hasło jest osobiste, niezależnie od tego, czy rejestrujesz się dobrowolnie czy w sposób zorganizowany. Zapamiętaj i zachowaj!	
      <p>	Wypełnij podstawowe pola po lewej stronie	
      <p>	W kolumnie „imię” wpisz, jak powinniśmy się do Ciebie zwracać. Nie musi to być Twoje prawdziwe imię. W razie wystąpienia problemów technicznych będziemy mogli się z Tobą skontaktować, podając Twój adres e-mail i imię.	
      <h4>	CO MUSISZ ZROBIĆ, ABY UZYSKAĆ ​​WYNIKI	</h4>
      <p>	Jeżeli zdajesz test w instytucji (placówce edukacyjnej, organizacji), wybierz afiliację z instytucją, a następnie wybierz interesującą Cię szkołę, uczelnię wyższą itp.). Dzięki temu uzyskasz dostęp do zbiorczych danych instytucji i będziesz mógł porównać z nimi swoje wyniki.	
      <p>	Jeżeli test przeprowadza organizator, wprowadź kod otrzymany od tej osoby.	
      <h4>	DLACZEGO TO JEST POTRZEBNE?	</h4>
      <p>	Rejestracja jest wymagana, aby zapewnić anonimowość danych uczestników podczas zbierania informacji naukowych na podstawie ich odpowiedzi. W przypadku gdy uczestnik zostanie skierowany na badania przez organizację lub organizatora, rejestracja pozwala na identyfikację osoby należącej do określonej grupy osób.	
      <p>	Technicznym celem rejestracji jest uzyskanie kodu hasła.	
      <p>	Funkcje kodu hasła. Zapewnia dostęp do: 1) modułu testowego; 2) przeglądanie danych swoich i uogólnionych danych grupy wszystkich uczestników konkretnego testu.	
      <p>	Kod hasła jest ważny bezterminowo (możesz z niego korzystać tak długo, jak długo będzie działał system testowy).	</div>

  </div>
  <?php
}

function print_footer() {
  ?>
    </div>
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
mail($email,'Rejestracja', "Dziękujemy za rejestrację, Twój kod do wzięcia udziału w ankiecie: $code", $headers);

print_header();
print_alert('success', 'Dziękujemy za rejestrację. Kod umożliwiający wypełnienie ankiety został wysłany na Twój adres e-mail.<a href="android_asset">Kontynuuj</a>');
print_footer();
