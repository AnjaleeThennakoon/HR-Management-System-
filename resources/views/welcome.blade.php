 <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<script>
    window.hrAppPage = @json($page ?? 'views/DashbordView');
    window.hrAppAdminOnly = @json($adminOnly ?? false);
</script>
<div id="app"></div>
</body>
</html>
