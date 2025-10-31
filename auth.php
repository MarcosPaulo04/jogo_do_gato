<?php
// auth.php - Sistema de autenticação
require_once 'config.php';

header('Content-Type: application/json');

$acao = $_POST['acao'] ?? '';

switch($acao) {
    case 'cadastrar':
        cadastrarUsuario();
        break;
    case 'login':
        fazerLogin();
        break;
    case 'logout':
        fazerLogout();
        break;
    case 'verificar_sessao':
        verificarSessao();
        break;
    default:
        echo json_encode(['sucesso' => false, 'mensagem' => 'Ação inválida']);
}

function cadastrarUsuario() {
    $usuario = $_POST['usuario'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    // Validações
    if(strlen($usuario) < 3) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário deve ter no mínimo 3 caracteres']);
        return;
    }
    
    if(strlen($senha) < 6) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Senha deve ter no mínimo 6 caracteres']);
        return;
    }
    
    try {
        $conn = getConnection();
        
        // Verifica se usuário já existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        
        if($stmt->fetch()) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário já existe']);
            return;
        }
        
        // Cadastra novo usuário
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO usuarios (usuario, senha) VALUES (?, ?)");
        $stmt->execute([$usuario, $senhaHash]);
        
        $usuarioId = $conn->lastInsertId();
        
        // Cria progresso inicial
        $stmt = $conn->prepare("INSERT INTO progresso_jogo (usuario_id) VALUES (?)");
        $stmt->execute([$usuarioId]);
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Cadastro realizado com sucesso!']);
        
    } catch(PDOException $e) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao cadastrar: ' . $e->getMessage()]);
    }
}

function fazerLogin() {
    $usuario = $_POST['usuario'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    // Login de teste: admin/admin (sem necessidade de cadastro)
    if ($usuario === 'admin' && $senha === 'admin') {
        $_SESSION['usuario_id'] = 0;
        $_SESSION['usuario'] = 'admin';
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Login realizado com sucesso!',
            'usuario' => 'admin',
            'progresso' => [
                'nivel_atual' => 1,
                'pontuacao' => 0,
                'moedas' => 0,
                'checkpoint_x' => 100,
                'checkpoint_y' => 400
            ]
        ]);
        return;
    }

    try {
        $conn = getConnection();
        
        $stmt = $conn->prepare("SELECT id, usuario, senha FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();
        
        if(!$user || !password_verify($senha, $user['senha'])) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário ou senha incorretos']);
            return;
        }
        
        // Define sessão
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario'] = $user['usuario'];
        
        // Busca progresso
        $stmt = $conn->prepare("SELECT * FROM progresso_jogo WHERE usuario_id = ?");
        $stmt->execute([$user['id']]);
        $progresso = $stmt->fetch();
        
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Login realizado com sucesso!',
            'usuario' => $user['usuario'],
            'progresso' => $progresso
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao fazer login: ' . $e->getMessage()]);
    }
}

function fazerLogout() {
    session_destroy();
    echo json_encode(['sucesso' => true, 'mensagem' => 'Logout realizado']);
}

function verificarSessao() {
    if(isset($_SESSION['usuario_id'])) {
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT * FROM progresso_jogo WHERE usuario_id = ?");
            $stmt->execute([$_SESSION['usuario_id']]);
            $progresso = $stmt->fetch();
            
            echo json_encode([
                'logado' => true,
                'usuario' => $_SESSION['usuario'],
                'progresso' => $progresso
            ]);
        } catch(PDOException $e) {
            echo json_encode(['logado' => false]);
        }
    } else {
        echo json_encode(['logado' => false]);
    }
}
?>