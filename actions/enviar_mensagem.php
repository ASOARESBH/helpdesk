<?php
/**
 * ERP Condomínio - Sistema de Chamados
 * Action: Enviar Mensagem no Chat do Chamado
 * Correção: Chaves de sessão padronizadas para 'cliente_id' e 'cliente_nome'
 */
require_once '../includes/config.php';
requireClientLogin();

// Log de debug para rastreamento
sys_log("enviar_mensagem.php | Iniciado | SESSION cliente_id=" . ($_SESSION['cliente_id'] ?? 'NULO') . " | METHOD=" . $_SERVER['REQUEST_METHOD'], 'DEBUG');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sys_log("enviar_mensagem.php | Método não permitido, redirecionando.", 'WARN');
    header('Location: ../painel.php');
    exit;
}

$chamadoId = (int)($_POST['chamado_id'] ?? 0);
$mensagem  = trim($_POST['mensagem'] ?? '');
$redirect  = $_POST['redirect'] ?? '../painel.php?tab=chat';

if (empty($mensagem) || $chamadoId <= 0) {
    sys_log("enviar_mensagem.php | Dados inválidos | chamado_id=$chamadoId | mensagem_vazia=" . (empty($mensagem) ? 'sim' : 'nao'), 'WARN');
    header('Location: ' . $redirect);
    exit;
}

$db = getDB();

// CORREÇÃO: Usar 'cliente_id' (padrão do sistema) em vez de 'client_id' (incorreto)
$clienteId   = $_SESSION['cliente_id'];
$clienteNome = $_SESSION['cliente_nome'];

// Verificar se o chamado pertence ao cliente
$stmt = $db->prepare('SELECT id, status FROM chamados WHERE id = ? AND cliente_id = ?');
$stmt->execute([$chamadoId, $clienteId]);
$chamado = $stmt->fetch();

if (!$chamado) {
    sys_log("enviar_mensagem.php | Chamado não encontrado ou não pertence ao cliente | chamado_id=$chamadoId | cliente_id=$clienteId", 'WARN');
    header('Location: ' . $redirect);
    exit;
}

if (in_array($chamado['status'], ['fechado', 'cancelado'])) {
    sys_log("enviar_mensagem.php | Chamado encerrado, mensagem não permitida | chamado_id=$chamadoId | status=" . $chamado['status'], 'WARN');
    header('Location: ' . $redirect);
    exit;
}

// Inserir mensagem do cliente
$db->prepare('
    INSERT INTO mensagens (chamado_id, autor, nome, mensagem)
    VALUES (?, "cliente", ?, ?)
')->execute([$chamadoId, $clienteNome, $mensagem]);

// Atualizar timestamp do chamado
$db->prepare('UPDATE chamados SET atualizado_em = NOW() WHERE id = ?')->execute([$chamadoId]);

sys_log("enviar_mensagem.php | Mensagem enviada com sucesso | chamado_id=$chamadoId | cliente_id=$clienteId | cliente_nome=$clienteNome", 'INFO');

header('Location: ' . $redirect);
exit;
