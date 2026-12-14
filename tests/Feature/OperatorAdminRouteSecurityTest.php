<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OperatorAdminRouteSecurityTest extends TestCase
{
    public function test_operator_admin_routes_are_get_only_and_role_protected(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'operator-admin.'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $this->assertContains('GET', $route->methods(), $route->getName());
            $this->assertNotContains('POST', $route->methods(), $route->getName());
            $this->assertNotContains('PUT', $route->methods(), $route->getName());
            $this->assertNotContains('PATCH', $route->methods(), $route->getName());
            $this->assertNotContains('DELETE', $route->methods(), $route->getName());
            $this->assertContains('role:operator_admin', $route->gatherMiddleware(), $route->getName());
        }
    }

    public function test_operator_admin_routes_cannot_be_managed_from_super_admin_dashboard(): void
    {
        $names = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => $route->getName());

        $this->assertNotContains('super-admin.operator-admin.index', $names);
        $this->assertNotContains('super-admin.operator-admin.store', $names);
    }

    public function test_operator_admin_cannot_open_other_role_dashboards(): void
    {
        $operator = new User([
            'name' => 'Operator Admin',
            'username' => 'operatoradmin',
            'email' => 'operator.admin@sipacak.local',
            'role' => 'operator_admin',
        ]);

        $this->actingAs($operator)
            ->get('/admin/dashboard')
            ->assertForbidden();

        $this->actingAs($operator)
            ->get('/super-admin/dashboard')
            ->assertForbidden();

        $this->actingAs($operator)
            ->get('/petugas/dashboard')
            ->assertForbidden();
    }
}
