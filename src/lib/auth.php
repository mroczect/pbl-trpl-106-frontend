<?php

declare(strict_types=1);

/**
 * Authentication session helpers.
 *
 * Manages the PHP side of authentication state. It stores the JWT returned by
 * the Rust API in `$_SESSION` and exposes small helpers that other PHP files
 * (page guards, views, action handlers) call instead of touching `$_SESSION`
 * directly.
 *
 * Responsibilities:
 *   - Store the JWT and user object after login or registration.
 *   - Report whether a JWT exists in the session.
 *   - Return the cached user object, or null.
 *   - Guard protected pages by redirecting unauthenticated visitors.
 *
 * Non-responsibilities:
 *   - Token validation. The JWT is opaque to PHP. Only the Rust API validates
 *     it. PHP stores it and forwards it as `Authorization: Bearer <token>` on
 *     subsequent requests (see `api_client.php`).
 *   - Token refresh. If the token expires, the next `api_request()` returns
 *     HTTP 401. The caller must then `clear_auth_session()` and redirect to
 *     login.
 *   - Password handling. Passwords never reach this file.
 *
 * Design decisions:
 *   - `$_SESSION['role']` is a string ('customer', 'agent', 'admin'), not the
 *     backend's numeric `id_role`. This makes PHP-side checks readable
 *     (`current_role() === 'admin'`) without scattering magic numbers.
 *   - `current_user()` returns whatever the backend sent at login time. It is
 *     not live data. If the backend changes a user mid-session, refresh the
 *     session or re-fetch via `api_request()`.
 *   - `session_start()` is guarded by `session_status()` so this file can be
 *     included from any entry point without warning.
 *
 * @package GalonKu\Auth
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Map the backend's numeric `id_role` to a stable role name.
 *
 * The Rust backend assigns:
 *   1 → customer (buyer)
 *   2 → agent    (depot owner)
 *   3 → admin
 *
 * Unknown values fall back to 'customer'. This is deliberate — a corrupted or
 * unrecognised role must never grant elevated access. If the backend adds a
 * new role, update this function; the fallback keeps unknown roles at the
 * lowest privilege level.
 *
 * @param int|string $idRole The `id_role` from the backend response.
 *
 * @return string One of 'customer', 'agent', 'admin'.
 */
function role_from_id(int|string $idRole): string
{
    return match ((int) $idRole) {
        2       => 'agent',
        3       => 'admin',
        default => 'customer',
    };
}

/**
 * Store authentication data in the PHP session.
 *
 * Call this exactly once per login or registration. It:
 *   1. Regenerates the session ID to prevent session fixation.
 *   2. Stores the JWT under `$_SESSION['jwt_token']`.
 *   3. Stores the raw user object under `$_SESSION['user']`.
 *   4. Stores the normalized role name under `$_SESSION['role']`.
 *
 * The JWT is treated as opaque. This file never decodes it, never inspects
 * its claims, and never checks its `exp`. If it expires before the PHP session
 * does, the next `api_request()` receives HTTP 401 and the caller must call
 * `clear_auth_session()` and redirect to login.
 *
 * @param string               $token The JWT returned by the Rust API.
 *                                     Must be non-empty.
 * @param array<string, mixed> $user  The user object returned by the API.
 *                                     Expected keys: `id`, `username`,
 *                                     `id_role`. Extra keys are preserved.
 *
 * @return void
 *
 * @throws InvalidArgumentException If `$token` is empty.
 */
function set_auth_session(string $token, array $user): void
{
    if ($token === '') {
        throw new InvalidArgumentException('set_auth_session: token must not be empty');
    }

    // Prevent session fixation: regenerate the session ID so any attacker-
    // supplied session ID becomes useless after login.
    session_regenerate_id(true);

    $_SESSION['jwt_token'] = $token;
    $_SESSION['user']      = $user;
    $_SESSION['role']      = $user['role'] ?? 'customer';
}

/**
 * Remove all authentication data from the session.
 *
 * Call this on logout, and whenever the backend returns HTTP 401. It unsets
 * the three auth keys but leaves the session itself alive so flash messages
 * (e.g., "your session expired") survive the redirect to login.
 *
 * If you need to fully destroy the session (including flash messages), follow
 * this call with `session_destroy()`.
 *
 * @return void
 */
function clear_auth_session(): void
{
    unset($_SESSION['jwt_token'], $_SESSION['user'], $_SESSION['role']);
}

/**
 * Check whether the current visitor has an active session.
 *
 * Reports only whether a JWT is present in the session. It does **not**
 * validate the token, check its expiry, or confirm the user still exists. A
 * visitor whose token expired an hour ago will still return `true` here; the
 * failure surfaces on the next `api_request()` call, which returns HTTP 401.
 *
 * Use this to gate UI that can be shown optimistically (e.g., a profile
 * dropdown). For data access, use `require_login()` — it re-checks the same
 * condition, but pairs the redirect with `exit` so control actually stops.
 *
 * @return bool True if `$_SESSION['jwt_token']` is set and non-empty.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['jwt_token']) && $_SESSION['jwt_token'] !== '';
}

/**
 * Return the JWT stored in the session, or null.
 *
 * Pass the result as the `$token` argument to `api_request()`:
 *
 *     api_request('GET', '/products', [], current_token());
 *
 * If you find yourself reading `$_SESSION['jwt_token']` directly anywhere else,
 * replace it with this function. A future storage change (HttpOnly cookie,
 * encrypted session, etc.) then requires editing only this file.
 *
 * @return string|null The raw JWT, or null when the visitor is not logged in.
 */
function current_token(): ?string
{
    $token = $_SESSION['jwt_token'] ?? null;

    return is_string($token) && $token !== '' ? $token : null;
}

/**
 * Return the authenticated user's cached data, or null.
 *
 * Reads the user object stored by `set_auth_session()` at login time. It
 * reflects login-time data, not live data. If the user's profile changes
 * elsewhere, this function keeps returning the old snapshot until the session
 * is refreshed by logging in again.
 *
 * @return array<string, mixed>|null
 */
function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;

    return is_array($user) ? $user : null;
}

/**
 * Return the normalized role name of the current visitor.
 *
 * @return string|null One of 'customer', 'agent', 'admin', or null when the
 *                     visitor is not logged in.
 */
function current_role(): ?string
{
    $role = $_SESSION['role'] ?? null;

    return is_string($role) ? $role : null;
}

/**
 * Redirect unauthenticated visitors to the login page.
 *
 * Use at the top of every protected PHP file:
 *
 *     require_once __DIR__ . '/../auth.php';
 *     require_login();
 *
 * When the visitor is authenticated, this function returns without side
 * effects. When they are not, it emits a `Location` header and exits. Callers
 * must not send output before this call, or PHP will warn "headers already
 * sent".
 *
 * @param string $loginUrl Where to send unauthenticated visitors. Default
 *                         points at the application's login page. Override for
 *                         deployments served from a subpath.
 *
 * @return void
 */
function require_login(string $loginUrl = '/index.php?page=auth/login'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Redirect visitors whose role is not in the allowed list.
 *
 * Use for role-specific pages:
 *
 *     require_role(['admin']);          // admin only
 *     require_role(['agent', 'admin']); // agent or admin
 *
 * Unauthenticated visitors hit the login page first. Authenticated but
 * unauthorized visitors get the 403 page. This function always exits.
 *
 * @param list<string> $allowedRoles Role names permitted to access the page.
 * @param string       $loginUrl     Where to send unauthenticated visitors.
 * @param string       $forbiddenUrl Where to send authenticated but
 *                                   unauthorized visitors.
 *
 * @return void
 */
function require_role(
    array $allowedRoles,
    string $loginUrl = '/index.php?page=auth/login',
    string $forbiddenUrl = '/index.php?page=404'
): void {
    require_login($loginUrl);
    if (!in_array(current_role(), $allowedRoles, true)) {
        header('Location: ' . $forbiddenUrl);
        exit;
    }
}
