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
      <h1>Реестрація</h1>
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
             Введіть валідний email
          </div>
        </div>
        <div class="mb-3">
          <label for="name" class="form-label">Ім'я або псевдонім</label>
          <input type="input" class="form-control" name="name" id="name">
        </div>
        <div class="mb-3">
          <label for="sex" class="form-label">Стать*</label>
          <select class="form-select" name="sex" id="sex" required>
            <option selected value="">Виберіть стать</option>
            <option value="1">Чол.</option>
            <option value="2">Жін.</option>
            <option value="3">Інша</option>
          </select>
          <div class="invalid-feedback">
             Ви маєте зробити вибір
          </div>
        </div>
        <div class="mb-3">
          <label for="birth_year" class="form-label">Рік народження*</label>
          <input type="number" class="form-control" name="birth_year" required id="birth_year" min="1900" max="<?php echo date("Y"); ?>" placeholder="PPPP">
          <div class="invalid-feedback">
             Введіть валідний рік
          </div>
        </div>
        <div class="mb-3">
          <label for="region-select" class="form-label">Область проживання*</label>
          <select class="form-select" name="region" id="region-select" required>
            <option selected value="">Виберіть область</option>
          </select>
          <div class="invalid-feedback">
             Ви маєте зробити вибір
          </div>
        </div>
        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="" id="accept_data">
            <label class="form-check-label" for="accept_data">
              Дозволяю аналіз даних з урахуванням афіліації (приналежності до установи)
            </label>
          </div>
        </div>
        <script type="text/javascript">
          $('#accept_data').change(function() {
            $('.school-hide').toggleClass('d-none')
          });
        </script>
        <div class="mb-3 school-hide d-none">
          <label for="city-select" class="form-label">Населений пункт</label>
          <select class="form-select" name="city" id="city-select">
            <option selected value="">Виберіть населений пункт</option>
          </select>
        </div>
        <div class="mb-3 school-hide d-none">
          <label for="school-select" class="form-label">Афіліація</label>
          <select class="form-select" name="school" id="school-select">
            <option selected value="">Виберіть навчальний заклад</option>
          </select>
        </div>
        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="" id="accept_elua" required>
            <label class="form-check-label" for="accept_elua">
              Погоджуюся з <a href="register_eula.html" target="_blank">умовами</a>*
            </label>
          </div>
          <div class="invalid-feedback">
             Ви маєте погодитись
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
            data-action='submit'>Зареєструватися</button>
        </div>
      </form>
    </div>
    <div class="col-sm">
      <h3>ІНСТРУКЦІЯ</h3>
      <p>Цей Модуль самореєстрації призначений для створення (автоматичної генерації) для вас унікального персонального конфіденційного коду-паролю для роботи в системі.  Код-пароль є персональним незалежно від того, чи ви реєструєтеся самостійно за власним бажанням, чи в організованому порядку. Запам’ятайте і зберігайте його!
      <p>Заповніть основні поля зліва
      <p>У графі ім’я напишіть, як до вас звертатися. Це не обов’язково ваше справжнє ім’я. Ми зможемо до вас звернутися, використовуючи ваш е-мейл та вказане ім’я при виникненні технічних питань.
      <h4>ЩО ТРЕБА ЗРОБИТИ, ЩОБ МАТИ МОЖЛИВІСТЬ ОТРИМАТИ СВОЇ РЕЗУЛЬТАТИ</h4>
      <p>Якщо Ви проходитимете тестування від установи (закладу освіти, організації), то виберіть приєднання до установи і оберіть  потрібну школу, ЗВО тощо). Це забезпечить ваш доступ до узагальнених даних установи і ви зможете порівняти з ними свої результати.
      <p>Якщо Ви будете проходити тестування від особи організатора, введіть код, який вам передала ця людина.
      <h4>ДЛЯ ЧОГО ЦЕ ПОТРІБНО</h4>
      <p>Реєстрація необхідна для забезпечення анонімності даних учасника при збиранні наукової інформації з ваших відповідей. У випадку спрямування учасника на дослідження якоюсь організацією чи організатором реєстрація дає змогу визначити Вас як належного до певної групи осіб.
      <p>Технічною метою реєстрації є отримання коду-паролю. 
      <p>Функції коду-паролю. Забезпечує доступ до: 1)тестувального модуля; 2) перегляду своїх даних  і даних групи всіх учасників конкретного тестування. 
      <p>Код-пароль діє протягом невизначено довгого періоду (ви можете користатись доти, поки буде працювати ця система тестування).
    </div>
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
mail($email,'Реєстрація', "Дякуємо, що зареєструвались, ваш код для проходження опитуваня: $code", $headers);

print_header();
print_alert('success', 'Дякуємо, що зареєструвались. Код для проходження опитуваня був надісланий на ваш email. <a href="android_asset">Продовжити</a>');
print_footer();
