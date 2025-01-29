<?php
	function redirectNext() {
		$NEW_LOC = "/index.html";
		if (isset($_GET["next"])) {
			$NEW_LOC = $_GET["next"];
		}
		header("Location: " . $NEW_LOC);
	}
?>
