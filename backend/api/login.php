<?php
session_start();

// Credenciales de prueba (en producción, esto vendría de la base de datos)
$valid_credentials = [
    'admin@barberia.com' => [
        'password' => 'password123',
        'name' => 'Admin Principal',
        'role' => 'admin',
        'id' => 1
    ]
];

// Si ya está logueado, redirigir al dashboard
if(isset($_SESSION['user_id'])) {
    header('Location: ../admin/dashboard.php');
    exit();
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if(isset($valid_credentials[$email]) && $valid_credentials[$email]['password'] === $password) {
        $_SESSION['user_id'] = $valid_credentials[$email]['id'];
        $_SESSION['user_name'] = $valid_credentials[$email]['name'];
        $_SESSION['user_role'] = $valid_credentials[$email]['role'];
        $_SESSION['user_email'] = $email;
        
        header('Location: ../admin/dashboard.php');
        exit();
    } else {
        $error = "Credenciales incorrectas. Usa: admin@barberia.com / password123";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Barbería Futura</title>
    <style>
        :root {
            --primary-color: #6C63FF;
            --secondary-color: #FF6B8B;
            --accent-color: #00D4FF;
            --dark-color: #0F0F1E;
            --light-color: #F0F0FF;
        }
        
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0F0F1E 0%, #1a1a2e 100%);
            color: var(--light-color);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            backdrop-filter: blur(10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }
        
        .login-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-logo h2 {
            color: var(--accent-color);
            margin: 0;
            font-size: 2rem;
        }
        
        .login-logo p {
            color: #aaa;
            margin: 5px 0 0 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--accent-color);
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(108, 99, 255, 0.5);
            border-radius: 10px;
            color: var(--light-color);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 15px rgba(0, 212, 255, 0.3);
        }
        
        .login-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(108, 99, 255, 0.4);
        }
        
        .error-message {
            background: rgba(255, 107, 139, 0.2);
            border: 1px solid var(--secondary-color);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            color: var(--secondary-color);
            text-align: center;
        }
        
        .demo-credentials {
            margin-top: 25px;
            padding: 20px;
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid var(--accent-color);
            border-radius: 10px;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .demo-credentials strong {
            color: var(--accent-color);
            display: block;
            margin-bottom: 10px;
        }
        
        .back-home {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-home a {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .back-home a:hover {
            color: var(--accent-color);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <h2><i class="fas fa-cogs"></i> ADMIN LOGIN</h2>
            <p>Barbería Futura - Panel de Control</p>
        </div>
        
        <?php if(isset($error)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required 
                       placeholder="admin@barberia.com"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required 
                       placeholder="password123">
            </div>
            
            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </button>
        </form>
        
        <div class="demo-credentials">
            <strong>Credenciales de prueba:</strong>
            <div style="background: rgba(0,0,0,0.2); padding: 10px; border-radius: 5px; margin-top: 5px;">
                <strong>Email:</strong> admin@barberia.com<br>
                <strong>Contraseña:</strong> password123
            </div>
        </div>
        
        <div class="back-home">
            <a href="/barberia_futurista/">
                <i class="fas fa-arrow-left"></i> Volver al sitio principal
            </a>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>