<title>Camagru</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/styles/global.css">
<script>
	const current_username = <?php 
		if ( isset($_SESSION['username']) ) {
			echo '"' . $_SESSION['username'] . '"';
		} else {
			echo 'null';
		}
	?>;
	const current_userid = <?php 
		if ( isset($_SESSION['userId']) ) {
			echo $_SESSION['userId'];
		} else {
			echo 'null';
		}
	?>;
</script>
<script src="/script/global.js"></script>
