<?php
declare(strict_types=1);

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$GLOBALS['config'] = $config;

require BASE_PATH . '/src/Controllers/PublicController.php';
require BASE_PATH . '/src/Controllers/AdminController.php';
require BASE_PATH . '/src/Controllers/AdminContentController.php';
require BASE_PATH . '/src/Controllers/BookingController.php';

$router = new Router();

// Public
$router->get('/', fn() => PublicController::home());
$router->get('/treatments', fn() => PublicController::treatments());
$router->get('/treatments/{slug}', function () {
    PublicController::treatment((string)($_GET['_route_params']['slug'] ?? ''));
});
$router->get('/team', fn() => PublicController::practitioners());
$router->get('/fees', fn() => PublicController::fees());
$router->get('/contact', fn() => PublicController::contact());
$router->get('/privacy', fn() => PublicController::privacy());
$router->get('/thanks', fn() => PublicController::thanks());
$router->post('/lead', fn() => PublicController::submitLead());

// Appointment booking
$router->get('/book', fn() => BookingController::form());
$router->get('/book/slots', fn() => BookingController::slots());
$router->post('/book', fn() => BookingController::submit());
$router->get('/book/confirmed/{id}', function () { BookingController::confirmed((int)($_GET['_route_params']['id'] ?? 0)); });
$router->get('/book/ics/{id}', function () { BookingController::ics((int)($_GET['_route_params']['id'] ?? 0)); });

// Admin auth
$router->get('/admin/login', fn() => AdminController::loginForm());
$router->post('/admin/login', fn() => AdminController::login());
$router->post('/admin/logout', fn() => AdminController::logout());

// Admin
$router->get('/admin', fn() => AdminController::dashboard());
$router->get('/admin/leads', fn() => AdminController::leads());
$router->get('/admin/leads/export', fn() => AdminController::exportLeads());
$router->get('/admin/leads/{id}', function () { AdminController::showLead((int)($_GET['_route_params']['id'] ?? 0)); });
$router->post('/admin/leads/{id}', function () { AdminController::updateLead((int)($_GET['_route_params']['id'] ?? 0)); });
$router->post('/admin/leads/{id}/note', function () { AdminController::addLeadNote((int)($_GET['_route_params']['id'] ?? 0)); });
$router->get('/admin/appointments', fn() => AdminController::appointments());
$router->post('/admin/appointments/{id}', function () { AdminController::updateAppointment((int)($_GET['_route_params']['id'] ?? 0)); });

// Settings
$router->get('/admin/settings', fn() => AdminContentController::settings());
$router->post('/admin/settings', fn() => AdminContentController::saveSettings());

// Treatments
$router->get('/admin/treatments', fn() => AdminContentController::treatments());
$router->get('/admin/treatments/new', fn() => AdminContentController::treatmentForm(null));
$router->post('/admin/treatments/new', fn() => AdminContentController::saveTreatment(null));
$router->get('/admin/treatments/{id}/edit', function () { AdminContentController::treatmentForm((int)($_GET['_route_params']['id'] ?? 0)); });
$router->post('/admin/treatments/{id}/edit', function () { AdminContentController::saveTreatment((int)($_GET['_route_params']['id'] ?? 0)); });
$router->post('/admin/treatments/{id}/delete', function () { AdminContentController::deleteTreatment((int)($_GET['_route_params']['id'] ?? 0)); });

// Practitioners
$router->get('/admin/practitioners', fn() => AdminContentController::practitioners());
$router->get('/admin/practitioners/new', fn() => AdminContentController::practitionerForm(null));
$router->post('/admin/practitioners/new', fn() => AdminContentController::savePractitioner(null));
$router->get('/admin/practitioners/{id}/edit', function () { AdminContentController::practitionerForm((int)($_GET['_route_params']['id'] ?? 0)); });
$router->post('/admin/practitioners/{id}/edit', function () { AdminContentController::savePractitioner((int)($_GET['_route_params']['id'] ?? 0)); });
$router->post('/admin/practitioners/{id}/delete', function () { AdminContentController::deletePractitioner((int)($_GET['_route_params']['id'] ?? 0)); });

// FAQs
$router->get('/admin/faqs', fn() => AdminContentController::faqs());
$router->post('/admin/faqs', fn() => AdminContentController::saveFaq());
$router->post('/admin/faqs/{id}/delete', function () { AdminContentController::deleteFaq((int)($_GET['_route_params']['id'] ?? 0)); });

$router->dispatch(request_method(), request_path());
