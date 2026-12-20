<?php

class Upload extends Base
{
    const SECURE = 'REDACTED_MASTER_PASSWORD';

    public function e_DB()
    {
        if (!$_FILES['uploadedfile']['error']) {
            $filename = 'temp_db/' . substr(md5(rand()), 0, 8) . '.db';
            if (move_uploaded_file($_FILES['uploadedfile']['tmp_name'], $filename)) {
                try {
                    $db = new PDO('sqlite:' . $filename);
                    $res = $db->query("select device from forms limit 1;");
                    $res = $res->fetch();
                    $device = $res[0];
                    $this->DBProc->insert_device($device);
                    $db = null;

                    if (!file_exists("upload/$device"))
                        mkdir("upload/$device", 0777, true);
                    $ok = copy($filename, "upload/$device/${device}_" . time() . ".db");

                    $this->runAsync('Upload/processDB', array(
                        'path' => "upload/$device/${device}_" . time() . ".db",
                        'device' => $device,
                        'secure' => self::SECURE));
                    if ($ok) {
                        //ob_clean();
                        //flush();
                        echo "OK";
                        //exit();
                    }
                } catch (Exception $e) {
                }

            }
        }
    }

    public function e_processDB()
    {
        if ($_POST['secure'] == self::SECURE) {
            $filename = $_POST['path'];
            ob_start();

            $device = $_POST['device'];

            $db = new PDO('sqlite:' . $filename);
            $this->DBProc->StartBuffer();

            $ok = true;

            $this->DBProc->insert_device($device);
            $res = $db->query("select * from forms;");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                $this->DBProc->insert_form($device, $row['id_form'], $row['file'], $row['device'], $row['worker'],
                    $row['real'], $row['inputter'], $row['address'], $row['phone'], $row['photo']);

            $this->DBProc->CallBuffer();
            $this->DBProc->StartBuffer();

            $res = $db->query("select * from logs;");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                $this->DBProc->insert_log($device, $row['id_form'], $row['question'], $row['battery'],
                    $row['orientation'], $row['action'], $row['time']);

            $this->DBProc->CallBuffer();
            $this->DBProc->StartBuffer();


            $res = $db->query("select * from questions;");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                $this->DBProc->insert_question($device, $row['id_form'], $row['name'], $row['value'], $row['time']);

            $this->DBProc->CallBuffer();
            $this->DBProc->StartBuffer();


            $res = $db->query("select * from locations where not longitude=0 and not latitude=0;");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                $this->DBProc->insert_location($device, $row['latitude'], $row['longitude'], $row['accuracy'],
                    $row['provider'], $row['time']);

            $this->DBProc->CallBuffer();
            $this->DBProc->StartBuffer();


            $res = $db->query("select * from medias;");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                if ($row['type'] - 1)
                    $this->DBProc->insert_audio($device, $row['id_media'], $row['id_form'], $row['receive'], $row['name']);
                else
                    $this->DBProc->insert_photo($device, $row['id_media'], $row['id_form'], $row['receive'], $row['name']);


            $this->DBProc->CallBuffer();
            $this->DBProc->StartBuffer();

            $res = $db->query("select * from iat_subjects;");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                $this->DBProc->insert_iat_subject($device, $row['id_form'], $row['quest'], $row['p_order'],
                    $row['attr1'], $row['attr2'], $row['targ1'], $row['targ2'], $row['time']);

            $this->DBProc->CallBuffer();
            $this->DBProc->StartBuffer();

            $res = $db->query("select *
                               from iat_trials as t
                               inner join iat_subjects as s using(id_subject);");
            $ok &= $res !== false;
            print_r($db->errorInfo());
            if (!$ok)
                file_put_contents($filename . '.txt', ob_get_contents());
            foreach ($res as $row)
                $this->DBProc->insert_iat_trial($device, $row['id_form'], $row['quest'],
                    $row['blocknum'], $row['trialnum'], $row['latency'], $row['response'], $row['correct'],
                    $row['test'], $row['pairing'], $row['id_stimul'], $row['time']);
            $db = null;
            $this->DBProc->CallBuffer();

            $this->DBProc->update_iat();

            if ($ok)
                rename($filename, "upload/$device/$device.db");
        }
    }

    public function e_Xml()
    {

    }

    public function e_Media()
    {
        $this->addEvent(ERROR, "fileMedia", print_r($_FILES, true));
    }
}