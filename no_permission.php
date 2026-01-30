<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&amp;display=swap" rel="stylesheet"/>

    <!-- Link to your external CSS files for header and sidebar -->
    <link rel="stylesheet" href="css/header.css"> <!-- Link to header CSS -->
    <link rel="stylesheet" href="css/sidebar.css"> <!-- Link to sidebar CSS -->
    
    <!-- Link to other relevant CSS files -->
    <link rel="stylesheet" href="css/dashboard.css">

    <script defer src="js/sidebar.js"></script> 

</head>
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            background-color: #f8f9fa;
        }
        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
        }
        .alert {
            width: 100%;
            max-width: 500px;
            padding: 30px;
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .alert h1 {
            font-size: 2rem;
            color: #0a0a45;
            margin-bottom: 20px;
        }
        .alert p {
            font-size: 1.2rem;
            color: #0a0a45;
            margin-bottom: 30px;
        }
        .btn-custom {
            background-color: #0a0a45;
            color: #fff;
            padding: 0.7em;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
            width: 300px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto;
            text-decoration: none;
        }
        .btn-custom:hover {
            background-color: #0a0a63;
        }
        .btn-custom span {
            margin-right: 10px;
        }


    </style>
</head>
<body>
    <?php include_once 'header.php' ; ?>
    <?php include_once 'sidebar.php' ; ?>

    <div class="container">
        <div class="alert text-center" role="alert">
            <h1><span class="fas fa-exclamation-triangle" aria-hidden="true"></span> Access Denied</h1>
            <p>You don't have permission to access this page.</p>
            <a href="login.php" class="btn btn-custom"><span class="fas fa-sign-in-alt" aria-hidden="true"></span> Go to Login</a>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
</body>
</html>
