<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\EnforceViewerReadOnly;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RolesTest extends AdminTestCase
{
    public function test_gate_matrix(): void
    {
        $matrix = [
            'view-admin' => ['owner' => true, 'staff' => true, 'viewer' => true, 'platform' => false],
            'manage-catalog' => ['owner' => true, 'staff' => true, 'viewer' => false, 'platform' => false],
            'manage-orders' => ['owner' => true, 'staff' => true, 'viewer' => false, 'platform' => false],
            'manage-settings' => ['owner' => true, 'staff' => false, 'viewer' => false, 'platform' => false],
            'export' => ['owner' => true, 'staff' => false, 'viewer' => false, 'platform' => false],
            'view-finance' => ['owner' => true, 'staff' => false, 'viewer' => false, 'platform' => false],
        ];
        foreach ($matrix as $gate => $roles) {
            foreach ($roles as $role => $allowed) {
                $this->assertSame($allowed, Gate::forUser($this->userWithRole($role))->allows($gate), "$gate/$role");
            }
        }
    }

    public function test_viewer_cannot_post_anything(): void
    {
        // No admin write routes exist yet, so exercise the middleware directly.
        $run = fn (string $role, string $method) => (new EnforceViewerReadOnly)->handle(
            tap(Request::create('/x', $method), fn ($r) => $r->setUserResolver(fn () => $this->userWithRole($role))),
            fn () => response('ok'),
        )->getStatusCode();

        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $m) {
            try {
                $run('viewer', $m);
                $this->fail("viewer $m allowed");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
            $this->assertSame(200, $run('staff', $m));
        }
        $this->assertSame(200, $run('viewer', 'GET'));
    }

    public function test_admin_group_carries_readonly_middleware(): void
    {
        $this->assertContains('admin.readonly', app('router')->getRoutes()->getByName('admin.home')->gatherMiddleware());
    }

    public function test_staff_cannot_open_settings(): void
    {
        // Settings pages arrive in Task 16; they must use this gate.
        $this->actingAs($this->userWithRole('staff'));
        $this->assertTrue(Gate::denies('manage-settings'));
        $this->assertTrue(Gate::allows('manage-catalog'));
    }
}
