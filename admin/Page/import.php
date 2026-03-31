<?php  

error_reporting(E_ALL ^ (E_NOTICE | E_WARNING));
$databasetable = "data";

set_include_path(get_include_path() . PATH_SEPARATOR . 'Classes/');
include 'PHPExcel/IOFactory.php';


// This is the file path to be uploaded.
$inputFileName = $_GET['fn']; 
try {
		$objPHPExcel = PHPExcel_IOFactory::load($inputFileName);
	} catch(Exception $e) {
		die('Error loading file "'.pathinfo($inputFileName,PATHINFO_BASENAME).'": '.$e->getMessage());
	}


$allDataInSheet = $objPHPExcel->getActiveSheet()->toArray(null,true,true,true);
$arrayCount = count($allDataInSheet);  // Here get total count of row in that Excel sheet

$importedCount = 0;
$errors = array();

for($i=2;$i<=$arrayCount;$i++){
	$a = $allDataInSheet[$i]["A"];
	$b = $allDataInSheet[$i]["B"];
	$c = $allDataInSheet[$i]["C"];
	$d = $allDataInSheet[$i]["D"];
	$e = $allDataInSheet[$i]["E"];

	// Skip empty rows - if all fields are empty, skip this row
	if (empty($a) && empty($b) && empty($c) && empty($d) && empty($e)) {
		continue;
	}

	global $link;

	// Use prepared statement to avoid SQL injection and special character issues
	$stmt = $link->prepare("INSERT INTO data (nis,nama2,nama,kelas,jk,status) VALUES(?,?,?,?,?,?)");
	if ($stmt) {
		$stmt->bind_param("sssssi", $c, $b, $a, $d, $e, $status);
		$status = 1;
		if ($stmt->execute()) {
			$importedCount++;
		} else {
			$errors[] = "Row " . $i . ": " . $stmt->error;
		}
		$stmt->close();
	} else {
		$errors[] = "Row " . $i . ": Prepare failed - " . $link->error;
	}
}

if ($importedCount > 0) {
	@unlink ("$inputFileName");
	header("location:?p=data&msg=send");
} else {
	die("Import failed. Errors: " . implode("<br>", $errors));
}

?>