<script type="text/javascript" src="/ga.js"></script>
Скачать базу<br/>
<form action="getBase.php" method="get">
    <input type="text" placeholder="с номера" name="from"/>
    <input type="text" placeholder="по номер" name="to"/>
    <input type="text" placeholder="анкета" name="file"/>
    <input type="text" placeholder="пароль" name="secure"/>
    <input type="submit"/>
    <input type="checkbox" name="time"/> час
</form>

<br/><br/><br/>
Залить базу<br/>
<form action="upload.php" method="post" enctype="multipart/form-data">
    <input type="file" name="uploadedfile"/>
    <input type="text" placeholder="девайс" name="device"/>
    <input type="text" placeholder="пароль" name="secure"/>
    <input type="submit"/>
</form>

<br/><br/><br/>
<form action="showBase.php" method="get">
    <input type="radio" name="action" value="1"/>Анкеты по людям<br/>
    <input type="radio" name="action" value="2"/>Анкеты по маршрутам<br/>
    <input type="radio" name="action" value="3"/>Детальний звіт по людині<br/>
    <input type="radio" name="action" value="4"/>Розрізи по областям<br/>
    <!-- <input type="radio" name="action" value="5"/>Розрізи по дослідженню<br/> -->
    <input type="radio" name="action" value="6"/>IAT<br/>
    <input type="radio" name="action" value="7"/>Кодування продукції<br/>
    <input type="radio" name="action" value="8"/>Рейтинг<br/>
    <input type="radio" name="action" value="9.1"/>Статус за школою<br/>
    <input type="radio" name="action" value="9.2"/>Статус за містом<br/>
    <input type="radio" name="action" value="9.3"/>Статус за областью<br/>
    <input type="radio" name="action" value="9.4"/>Статус всі<br/>
    <input type="radio" name="action" value="9.5"/>Статус за анкетою<br/>
    <input type="text" name="data"/><br/>
    <input type="text" placeholder="пароль" name="secure"/>
    <input type="submit"/>
</form>