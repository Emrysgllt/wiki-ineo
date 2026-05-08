<?php

use Core\Router\Router;

$router = new Router();

// ─── Auth ───────────────────────────────────────────────────────────────────
$router->get('/login',       'AuthController@showLogin',   'auth.login');
$router->post('/login',      'AuthController@login');
$router->get('/login/2fa',   'AuthController@show2fa',     'auth.2fa');
$router->post('/login/2fa',  'AuthController@verify2fa');
$router->get('/logout',      'AuthController@logout',      'auth.logout');

// ─── Authenticated routes ────────────────────────────────────────────────────
$router->group('', function (Router $r) {

    // Dashboard
    $r->get('/',          'DashboardController@index',  'dashboard');
    $r->get('/dashboard', 'DashboardController@index');

    // Profil
    $r->get('/profile',             'ProfileController@index',      'profile');
    $r->post('/profile',            'ProfileController@update');
    $r->post('/profile/2fa/setup',  'ProfileController@setup2fa',   'profile.2fa.setup');
    $r->post('/profile/2fa/enable', 'ProfileController@enable2fa');
    $r->post('/profile/2fa/disable','ProfileController@disable2fa');

    // Favoris
    $r->post('/favorites/{id}/toggle', 'FavoriteController@toggle', 'favorites.toggle');

    // Dossiers
    $r->get('/folders',               'FolderController@index',   'folders.index');
    $r->get('/folders/{id}',          'FolderController@show',    'folders.show');
    $r->get('/folders/{id}/tree',     'FolderController@tree',    'folders.tree');
    $r->post('/folders',              'FolderController@store',   'folders.store');
    $r->post('/folders/{id}',         'FolderController@update',  'folders.update');
    $r->post('/folders/{id}/delete',  'FolderController@delete',  'folders.delete');
    $r->post('/folders/{id}/permissions', 'FolderController@permissions', 'folders.permissions');

    // Documents
    $r->get('/documents/{id}',              'DocumentController@show',     'documents.show');
    $r->get('/documents/{id}/download',     'DocumentController@download', 'documents.download');
    $r->get('/documents/{id}/preview',      'DocumentController@preview',  'documents.preview');
    $r->post('/documents',                  'DocumentController@store',    'documents.store');
    $r->post('/documents/{id}',             'DocumentController@update',   'documents.update');
    $r->post('/documents/{id}/delete',      'DocumentController@delete',   'documents.delete');
    $r->post('/documents/{id}/restore',     'DocumentController@restore',  'documents.restore');
    $r->post('/documents/{id}/permissions', 'DocumentController@permissions');
    $r->get('/documents/{id}/versions',     'DocumentController@versions', 'documents.versions');

    // Recherche
    $r->get('/search',  'SearchController@index',  'search');
    $r->post('/search', 'SearchController@search');

    // Clients
    $r->get('/clients',                    'ClientController@index',          'clients.index');
    $r->get('/clients/{id}',               'ClientController@show',           'clients.show');
    $r->post('/clients',                   'ClientController@store',          'clients.store');
    $r->post('/clients/{id}',              'ClientController@update',         'clients.update');
    $r->post('/clients/{id}/delete',       'ClientController@delete',         'clients.delete');
    $r->get('/clients/{id}/contacts',      'ClientController@contacts',       'clients.contacts');
    $r->post('/clients/{id}/contacts',     'ClientController@storeContact');
    $r->post('/clients/{id}/contacts/{cid}', 'ClientController@updateContact');
    $r->post('/clients/{id}/contacts/{cid}/delete', 'ClientController@deleteContact');
    $r->get('/clients/{id}/procedures',    'ClientController@procedures',     'clients.procedures');
    $r->post('/clients/{id}/procedures',   'ClientController@storeProcedure');
    $r->post('/clients/{id}/procedures/{pid}', 'ClientController@updateProcedure');

}, ['Auth']);

// ─── Admin ───────────────────────────────────────────────────────────────────
$router->group('/admin', function (Router $r) {

    $r->get('/',                 'AdminController@index',       'admin.dashboard');
    $r->get('/users',            'AdminController@users',       'admin.users');
    $r->post('/users',           'AdminController@storeUser');
    $r->post('/users/{id}',      'AdminController@updateUser');
    $r->post('/users/{id}/delete','AdminController@deleteUser');
    $r->post('/users/{id}/lock', 'AdminController@lockUser');
    $r->get('/groups',           'AdminController@groups',      'admin.groups');
    $r->post('/groups',          'AdminController@storeGroup');
    $r->post('/groups/{id}',     'AdminController@updateGroup');
    $r->get('/audit',            'AdminController@audit',       'admin.audit');
    $r->get('/obsolete',         'AdminController@obsolete',    'admin.obsolete');
    $r->get('/config',           'AdminController@config',      'admin.config');
    $r->post('/config',          'AdminController@saveConfig');

}, ['Auth', 'AdminOnly']);

// ─── API JSON ────────────────────────────────────────────────────────────────
$router->group('/api', function (Router $r) {

    $r->get('/me',                     'Api\UserController@me');
    $r->get('/folders/{id}/children',  'Api\FolderController@children');
    $r->get('/documents/{id}',         'Api\DocumentController@get');
    $r->post('/documents/{id}/view',   'Api\DocumentController@trackView');
    $r->get('/search',                 'Api\SearchController@search');
    $r->get('/notifications',          'Api\NotificationController@index');
    $r->post('/notifications/{id}/read','Api\NotificationController@markRead');
    $r->post('/notifications/read-all', 'Api\NotificationController@readAll');
    $r->get('/clients',                'Api\ClientController@list');
    $r->get('/admin/stats',            'Api\AdminController@stats');
    $r->post('/admin/users/{id}/toggle','Api\AdminController@toggleUser');

}, ['Auth', 'ApiAuth']);

return $router;
