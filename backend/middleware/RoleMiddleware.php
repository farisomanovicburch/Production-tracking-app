<?php
require_once __DIR__ . '/../utils/exceptions.php';
require_once __DIR__ . '/../utils/Roles.php';

/*
 * The second of the three questions: "may your ROLE call this endpoint?" The list of allowed roles is a constructor
 * argument, so one class serves every rule:
 *
 *   ->addMiddleware(new RoleMiddleware([Roles::ADMIN]))                    // admins only
 *   ->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::OPERATOR]))   // both
 *
 * It must run AFTER AuthMiddleware, because the role it reads is the one AuthMiddleware stored. Every route file sits
 * inside the protected group of index.php, and a group's middleware runs before a route's own, so a request without a
 * token is answered 401 by AuthMiddleware and never gets here.
 *
 * It throws instead of answering by itself: ErrorMiddleware turns the exception into the usual JSON error and writes the
 * 403 with the user and role to error.log. Flight::halt(403) would skip both.
 */
class RoleMiddleware
{
    private $allowedRoles;

    public function __construct(array $allowedRoles)
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function before($params)
    {
        $user = Flight::get('user');

        // Strict comparison, and a missing role is null: null is never in the list, so "no user" and "no role" mean no.
        if (!in_array($user['role'] ?? null, $this->allowedRoles, true)) {
            throw new ForbiddenException('You do not have permission to do this.');
        }
    }
}
