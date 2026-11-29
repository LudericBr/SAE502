<?php
// includes/api.php
// Petits outils pour les endpoints JSON appelés en AJAX (get_log.php, get_alertes.php).

// Si PHP plante (erreur fatale), on renvoie quand même un JSON lisible
// au lieu d'une réponse vide (qui donne "JSON.parse: unexpected end of data" côté JS).
function activerErreursJson(): void {
    ini_set('display_errors', '0');
    register_shutdown_function(function () {
        $e = error_get_last();
        if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            error_log("SecurLog - fatal : {$e['message']} ({$e['file']}:{$e['line']})");
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['erreur' => 'Erreur PHP : ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')']);
        }
    });
}

function repondreJson(int $code, array $data): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    // JSON_INVALID_UTF8_SUBSTITUTE : une ligne de log binaire/mal encodée ne casse pas toute la réponse
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
