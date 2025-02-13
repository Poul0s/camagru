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


	String.prototype.urlify = function() {
		return this.replace(/[%&\/#]/g, c => "%" + c.charCodeAt(0).toString(16));
	}
</script>
