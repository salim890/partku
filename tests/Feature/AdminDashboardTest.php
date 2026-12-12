<?php

use App\Models\User;

test('unauthenticated user cannot access admin pages', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->get('/admin/orders')->assertRedirect('/login');
    $this->get('/admin/users')->assertRedirect('/login');
});

test('customer user gets 403 forbidden on admin pages', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)->get('/admin')->assertStatus(403);
    $this->actingAs($customer)->get('/admin/orders')->assertStatus(403);
    $this->actingAs($customer)->get('/admin/users')->assertStatus(403);
});

test('admin can access dashboard, orders, and users pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin')->assertStatus(200);
    $this->actingAs($admin)->get('/admin/orders')->assertStatus(200);
    $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
});
