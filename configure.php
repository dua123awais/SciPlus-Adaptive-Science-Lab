<?php
if(PHP_SAPI!=='cli')exit;
$file=__DIR__.'/public/config.php';
if(file_exists($file))exit("Configuration already exists.\n");
function ask($prompt){echo $prompt.' ';return trim(fgets(STDIN));}
$c=['host'=>ask('Database host (usually 127.0.0.1)'), 'db'=>ask('Database name'), 'login'=>ask('Database username'), 'pass'=>ask('Database password (visible in this terminal)')];
$password=bin2hex(random_bytes(12));
$c['key']=hash('sha256',$password);
umask(0077);
if(!file_put_contents($file,"<?php\nreturn ".var_export($c,true).";\n"))exit(1);
echo "Teacher username is teacher. Save this private password now.\n$password\n";
