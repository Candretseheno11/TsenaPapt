<?php
/**
 * app/helpers.php : fonctions utilitaires de présentation / requête (pas de SQL ici).
 *
 * Hypothèses (déjà en place dans ton projet) :
 *  - Flight::db() renvoie un PDO SQLite (ERRMODE_EXCEPTION, FETCH_ASSOC, foreign_keys = ON)
 *  - session_start() est appelé dans index.php
 *  - après la connexion : $_SESSION['user'] = ['id' => 1, 'name' => '...', 'role' => 'gestionnaire']
 *  - Flight::set('flight.views.path', __DIR__ . '/views');
 */

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function currency(): string { return defined('CURRENCY') ? CURRENCY : 'Ar'; }
function money($n): string { return number_format((int) $n, 0, ',', ' ') . ' ' . currency(); }
function current_user(): ?array { return $_SESSION['user'] ?? null; }

function pagination_page(): ?int
{
    $value = $_GET['page'] ?? '1';
    $page = (is_string($value) || is_int($value)) ? filter_var((string) $value, FILTER_VALIDATE_INT) : false;
    if ($page === false || $page < 1) {
        Flight::response()->status(400);
        Flight::response()->write('Le numéro de page est invalide.');
        return null;
    }

    return $page;
}

/* ---------- Messages flash (succès / erreur après une redirection) ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flash_pull(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- Rendu d'une vue dans le layout ---------- */
function page(string $view, array $data = [], string $title = ''): void
{
    Flight::render($view, $data, 'content');
    Flight::render('layout', ['title' => $title]);
}

/* ---------- Formulaire : jeton à usage unique (anti-CSRF + anti double envoi) ---------- */
function csrf_field(): string
{
    $n = bin2hex(random_bytes(16));
    $_SESSION['nonces'][$n] = time();
    $_SESSION['nonces'] = array_slice($_SESSION['nonces'], -30, null, true);
    return '<input type="hidden" name="_nonce" value="' . $n . '">';
}

/** À appeler au début de chaque POST. false = la réponse a déjà été envoyée, faire "return". */
function form_begin(): bool
{
    $n = (string) ($_POST['_nonce'] ?? '');
    if (isset($_SESSION['nonce_done'][$n])) {            // double envoi : on renvoie vers le résultat déjà créé
        Flight::redirect($_SESSION['nonce_done'][$n]);
        return false;
    }
    if (!isset($_SESSION['nonces'][$n])) {               // jeton absent ou expiré
        flash('error', 'Le formulaire a expiré, merci de le renvoyer.');
        Flight::redirect(strtok($_SERVER['REQUEST_URI'], '?'));
        return false;
    }
    unset($_SESSION['nonces'][$n]);                      // usage unique
    return true;
}

/** À appeler après un POST réussi : mémorise le résultat puis redirige. */
function form_done(string $url): void
{
    $_SESSION['nonce_done'][(string) ($_POST['_nonce'] ?? '')] = $url;
    $_SESSION['nonce_done'] = array_slice($_SESSION['nonce_done'], -30, null, true);
    Flight::redirect($url);
}
