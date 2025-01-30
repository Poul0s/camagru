<?php
	function redirectNext() {
		$NEW_LOC = "/index.php";
		if (isset($_GET["next"])) {
			$NEW_LOC = $_GET["next"];
		}
		header("Location: " . $NEW_LOC);
	}
?>
