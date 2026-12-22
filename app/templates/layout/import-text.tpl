<!doctype html>
<html lang="de">
<head>
	<meta charset="utf-8">
	<title>Text übernehmen</title>
</head>
<body>
	<p>Der Text konnte nicht übernommen werden. Bitte prüfe die Textlänge und den Browserspeicher.</p>
	<script>
		sessionStorage.setItem('input', <?=json_encode($text, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)?>)
		location.replace('/')
	</script>
</body>
</html>
