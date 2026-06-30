<?php
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/POP3.php';
require __DIR__ . '/PHPMailer/src/OAuthTokenProvider.php';
require __DIR__ . '/PHPMailer/src/OAuth.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
class Mailer{

    public function dathang($tieude, $noidung,$maildathang){
    //print_r($mail);
    $mail = new PHPMailer(true);
    $mail->CharSet='UTF-8';
        try {
            //Server settings
            $mail->SMTPDebug = 0;                                 // Enable verbose debug output
            $mail->isSMTP();                                      // Set mailer to use SMTP
            $mail->Host = 'smtp.gmail.com';  // Specify main and backup SMTP servers
            $mail->SMTPAuth = true;                               // Enable SMTP authentication
            $mail->Username = 'vkhang482@gmail.com';                 // SMTP username
            $mail->Password = 'daqo cnxc feum jnnr';                           // SMTP password
            $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
            $mail->Port = 587;                                    // TCP port to connect to
        
            //Recipients
            $mail->setFrom('vkhang482@gmail.com', 'Mailer');
            $mail->addAddress($maildathang, 'Sương');     // Add a recipient
           // $mail->addAddress('suong.ta.64cntt@ntu.edu.vn');            
            // Name is optional
            // $mail->addReplyTo('info@example.com', 'Information');
            // $mail->addCC('cc@example.com');
            // $mail->addBCC('bcc@example.com');
        
            //Attachments
            // $mail->addAttachment('/var/tmp/file.tar.gz');         // Add attachments
            // $mail->addAttachment('/tmp/image.jpg', 'new.jpg');    // Optional name
        
            //Content
            $mail->isHTML(true);                                  // Set email format to HTML
            $mail->Subject = $tieude;
            $mail->Body    = $noidung;
            // $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
        
            $mail->send();
            $_SESSION['mail_sent'] = true;
        } catch (Exception $e) {
            echo 'Message could not be sent. Mailer Error: ', $mail->ErrorInfo;
        }
    }
     public function sendOTP($maildathang, $otp) {
        $mail = $this->setupMail();
        try {
            $mail->addAddress($maildathang);
            $mail->isHTML(true);
            $mail->Subject = $tieude;
            $mail->Body = $noidung;
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mailer OTP Error: " . $mail->ErrorInfo);
            return false;
        }
    }


}

?>