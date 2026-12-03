<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AppController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ChurchNeedController;
use App\Http\Controllers\Community;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EmpowermentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GiveController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\MediaFileController;
use App\Http\Controllers\MediaRequestController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrayerRequestController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StudioOverlayController;
use App\Http\Controllers\TestimonyController;
use App\Http\Controllers\TicketOrderController;
use App\Http\Controllers\TokenOrderController;
use App\Http\Controllers\Unit;
use App\Http\Controllers\Vendor;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\WelfarePageController;
use App\Support\ServerCheck;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/watch', [PageController::class, 'watch'])->name('watch');
Route::get('/events', [EventController::class, 'index'])->name('events');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event}/calendar.ics', [EventController::class, 'calendar'])->name('events.calendar');
Route::post('/events/{event}/book', [TicketOrderController::class, 'store'])->middleware('throttle:10,1')->name('events.book');
Route::middleware('signed')->group(function () {
    Route::get('/tickets/{order}', [TicketOrderController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{order}/pay', [TicketOrderController::class, 'pay'])->middleware('throttle:10,1')->name('tickets.pay');
    Route::post('/tickets/{order}/tokens', [TicketOrderController::class, 'payWithTokens'])->middleware(['auth', 'throttle:10,1'])->name('tickets.tokens');
});
Route::get('/welfare', [WelfarePageController::class, 'show'])->name('welfare');
Route::post('/welfare/items', [WelfarePageController::class, 'pledge'])->middleware('throttle:6,1')->name('welfare.pledge');
Route::post('/welfare/partners', [WelfarePageController::class, 'partner'])->middleware('throttle:6,1')->name('welfare.partner');
Route::post('/welfare/volunteers', [WelfarePageController::class, 'volunteer'])->middleware('throttle:6,1')->name('welfare.volunteer');
Route::post('/welfare/messages', [WelfarePageController::class, 'message'])->middleware('throttle:6,1')->name('welfare.message');
Route::get('/give', [GiveController::class, 'create'])->name('give');
Route::post('/give/needs/{need}/provide', [ChurchNeedController::class, 'provide'])->middleware('throttle:6,1')->name('give.provide');
Route::post('/give', [GiveController::class, 'store'])->middleware('throttle:10,1')->name('give.store');
Route::get('/give/thanks/{gift}', [GiveController::class, 'thanks'])->middleware('signed')->name('give.thanks');

Route::get('/testimonies', [TestimonyController::class, 'index'])->name('testimonies.index');
Route::get('/testimonies/{testimony}', [TestimonyController::class, 'show'])->name('testimonies.show');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/{slug}/share/{format}.png', [BlogController::class, 'shareImage'])->where('slug', '[a-z0-9-]+')->whereIn('format', ['square', 'story', 'wide'])->middleware('throttle:60,1')->name('blog.share-image');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/gallery/{album}', [GalleryController::class, 'show'])->name('gallery.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Member marketplace.
// Youth empowerment: the programme page and its application form.
Route::get('/empowerment', [EmpowermentController::class, 'current'])->name('empowerment.index');
Route::get('/empowerment/{programme}', [EmpowermentController::class, 'show'])->name('empowerment.show');
Route::post('/empowerment/{programme}', [EmpowermentController::class, 'apply'])->middleware('throttle:6,1')->name('empowerment.apply');
Route::get('/empowerment/applications/{application}', [EmpowermentController::class, 'status'])->middleware('signed')->name('empowerment.status');

Route::get('/market', [MarketController::class, 'index'])->name('market.index');
Route::get('/market/open-a-shop', [MarketController::class, 'apply'])->name('market.apply');
Route::post('/market/open-a-shop', [MarketController::class, 'storeApplication'])->middleware('throttle:5,1')->name('market.apply.store');
Route::get('/market/shops/{shop}', [MarketController::class, 'shop'])->name('market.shop');
Route::get('/market/products/{product}', [MarketController::class, 'product'])->name('market.product');
Route::get('/market/products/{product}/share/{format}.png', [MarketController::class, 'productImage'])->whereIn('format', ['square', 'story', 'wide', 'qr'])->middleware('throttle:60,1')->name('market.product.image');
Route::get('/market/shops/{shop}/share/{format}.png', [MarketController::class, 'shopImage'])->whereIn('format', ['square', 'story', 'wide', 'qr'])->middleware('throttle:60,1')->name('market.shop.image');
Route::post('/market/products/{product}/enquire', [MarketController::class, 'enquire'])->middleware('throttle:5,1')->name('market.enquire');
Route::middleware('auth')->group(function () {
    Route::post('/market/products/{product}/tokens', [TokenOrderController::class, 'store'])->middleware('throttle:10,1')->name('market.tokens');
    Route::post('/account/token-orders/{order}/cancel', [TokenOrderController::class, 'cancel'])->name('token-orders.cancel');
});

// Vendors manage their shop here.
Route::prefix('vendor')->name('vendor.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Vendor\AuthController::class, 'create'])->name('login');
        Route::post('/login', [Vendor\AuthController::class, 'store'])->name('login.store');
        Route::get('/forgot-password', [Vendor\AuthController::class, 'forgot'])->name('password.request');
        Route::post('/forgot-password', [Vendor\AuthController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/set-password/{token}', [Vendor\AuthController::class, 'editPassword'])->name('password.edit');
        Route::post('/set-password', [Vendor\AuthController::class, 'updatePassword'])->middleware('throttle:10,1')->name('password.update');
    });

    Route::middleware(['auth', 'can:run-shop'])->group(function () {
        Route::post('/logout', [Vendor\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [Vendor\HomeController::class, 'index'])->name('home');
        Route::get('/enquiries', [Vendor\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}', [Vendor\EnquiryController::class, 'markRead'])->name('enquiries.read');
        Route::get('/subscription', [Vendor\SubscriptionController::class, 'index'])->name('subscription.index');
        Route::get('/storefront', [Vendor\StorefrontController::class, 'edit'])->name('storefront.edit');
        Route::post('/storefront', [Vendor\StorefrontController::class, 'update'])->middleware('throttle:20,1')->name('storefront.update');
        Route::put('/storefront/sections', [Vendor\StorefrontController::class, 'collections'])->name('storefront.collections');
        Route::get('/shop', [Vendor\ShopController::class, 'edit'])->name('shop.edit');
        Route::put('/shop', [Vendor\ShopController::class, 'update'])->name('shop.update');
        Route::post('/subscription', [Vendor\SubscriptionController::class, 'store'])->middleware('throttle:10,1')->name('subscription.store');
        Route::get('/token-orders', [Vendor\TokenOrderController::class, 'index'])->name('token-orders.index');
        Route::post('/token-orders/complete', [Vendor\TokenOrderController::class, 'complete'])->name('token-orders.complete');
        Route::post('/token-orders/{order}/decline', [Vendor\TokenOrderController::class, 'decline'])->name('token-orders.decline');
        Route::resource('products', Vendor\ProductController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::post('/products/{product}/toggle', [Vendor\ProductController::class, 'toggle'])->name('products.toggle');
        Route::get('/share', [Vendor\ShareController::class, 'index'])->name('share.index');
    });
});

// Paid notice board for other churches and businesses.
Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
Route::get('/notices/advertise', [NoticeController::class, 'create'])->name('notices.create');
Route::post('/notices', [NoticeController::class, 'store'])->middleware('throttle:10,1')->name('notices.store');
Route::middleware('signed')->group(function () {
    Route::get('/notices/{notice}/status', [NoticeController::class, 'status'])->name('notices.status');
    Route::post('/notices/{notice}/pay', [NoticeController::class, 'pay'])->middleware('throttle:10,1')->name('notices.pay');
});

// Public forms, rate limited to slow down spam.
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/prayer-requests', [PrayerRequestController::class, 'store'])->name('prayer-requests.store');
    Route::post('/newsletter', [NewsletterSubscriptionController::class, 'store'])->name('newsletter.store');
});

// The installable app: manifest, icons, service worker, offline page and notifications.
Route::get('/manifest.webmanifest', [AppController::class, 'manifest'])->name('app.manifest');
Route::get('/app-icon-{size}.png', [AppController::class, 'icon'])->whereNumber('size')->name('app.icon');
Route::get('/sw.js', [AppController::class, 'serviceWorker'])->name('app.sw');
Route::get('/offline', [AppController::class, 'offline'])->name('app.offline');
Route::middleware('throttle:20,1')->group(function () {
    Route::post('/push/subscribe', [AppController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [AppController::class, 'unsubscribe'])->name('push.unsubscribe');
});

// Weekly email: confirm and unsubscribe links (the token is the secret).
Route::get('/newsletter/confirm/{token}', [NewsletterSubscriptionController::class, 'confirm'])->where('token', '[A-Za-z0-9]{40}')->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterSubscriptionController::class, 'unsubscribeForm'])->where('token', '[A-Za-z0-9]{40}')->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [NewsletterSubscriptionController::class, 'unsubscribe'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1')->name('newsletter.unsubscribe.store');

// Member accounts: joining the church register, signing in, and the member's own page.
Route::middleware('guest')->group(function () {
    Route::get('/login', [Account\AuthController::class, 'create'])->name('login');
    Route::post('/login', [Account\AuthController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [Account\AuthController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [Account\AuthController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [Account\AuthController::class, 'editPassword'])->name('password.reset');
    Route::post('/reset-password', [Account\AuthController::class, 'updatePassword'])->middleware('throttle:10,1')->name('password.update');
});
Route::get('/join', [Account\AuthController::class, 'join'])->name('join');
Route::post('/join', [Account\AuthController::class, 'storeJoin'])->middleware('throttle:5,1')->name('join.store');
Route::middleware('auth')->group(function () {
    Route::post('/logout', [Account\AuthController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [Account\PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [Account\PasswordController::class, 'update'])->middleware('throttle:10,1')->name('account.password.update');
    Route::get('/account', [Account\AccountController::class, 'show'])->name('account');
    Route::put('/account', [Account\AccountController::class, 'update'])->name('account.update');
    Route::get('/account/tokens', [Account\AccountController::class, 'tokens'])->name('account.tokens');
    Route::get('/account/messages', [Account\InboxController::class, 'index'])->name('account.inbox');
    Route::get('/account/classes', [Account\TrainingController::class, 'index'])->name('account.classes');
    Route::get('/account/welfare', [Account\WelfareController::class, 'index'])->name('account.welfare');
    Route::post('/account/welfare', [Account\WelfareController::class, 'store'])->middleware('throttle:5,1')->name('account.welfare.store');
    Route::get('/account/welfare/cases/{case}', [Account\WelfareController::class, 'show'])->name('account.welfare.case');
    Route::post('/account/welfare/packages/{package}', [Account\WelfareController::class, 'apply'])->middleware('throttle:10,1')->name('account.welfare.apply');
    Route::post('/account/welfare/applications/{application}/withdraw', [Account\WelfareController::class, 'withdraw'])->name('account.welfare.withdraw');
    Route::post('/account/welfare/cases/{case}', [Account\WelfareController::class, 'note'])->name('account.welfare.note');
    Route::get('/check-in', [Account\CheckInController::class, 'show'])->name('check-in');
    Route::get('/services/{service}/join', [Account\JoinController::class, 'show'])->name('services.join');
    Route::post('/services/{service}/join', [Account\JoinController::class, 'open'])->middleware('throttle:20,1')->name('services.open');
    Route::post('/services/{service}/watching', [Account\JoinController::class, 'watching'])->middleware('throttle:10,1')->name('services.watching');
    Route::post('/check-in', [Account\CheckInController::class, 'store'])->middleware('throttle:10,1')->name('check-in.store');
    Route::post('/account/declare', [Account\AccountController::class, 'declare'])->middleware('throttle:10,1')->name('account.declare');
    Route::post('/account/units', [Account\AccountController::class, 'requestUnit'])->middleware('throttle:10,1')->name('account.units.request');
    Route::delete('/account/units/{unitRequest}', [Account\AccountController::class, 'cancelUnitRequest'])->name('account.units.cancel');
    Route::post('/account/training', [Account\AccountController::class, 'training'])->name('account.training');
    Route::put('/account/birthday', [Account\AccountController::class, 'birthday'])->name('account.birthday');
    Route::get('/account/birthday-card.png', [Account\AccountController::class, 'birthdayCard'])->middleware('throttle:20,1')->name('account.birthday-card');
    Route::get('/account/feedback', [Account\FeedbackController::class, 'index'])->name('account.feedback');
    Route::post('/account/feedback/services/{service}', [Account\FeedbackController::class, 'rate'])->middleware('throttle:20,1')->name('account.feedback.rate');
    Route::post('/account/feedback/suggestions', [Account\FeedbackController::class, 'suggest'])->middleware('throttle:5,1')->name('account.feedback.suggest');
    Route::get('/account/prayer', [Account\PrayerController::class, 'index'])->name('account.prayer');
    Route::post('/account/prayer', [Account\PrayerController::class, 'store'])->middleware('throttle:10,1')->name('account.prayer.store');
    Route::get('/account/prayer/wall', [Account\PrayerController::class, 'wall'])->name('account.prayer.wall');
    Route::post('/account/prayer/{prayer}/answered', [Account\PrayerController::class, 'answered'])->name('account.prayer.answered');
    Route::delete('/account/prayer/{prayer}', [Account\PrayerController::class, 'destroy'])->name('account.prayer.destroy');
    Route::post('/account/prayer/{prayer}/pray', [Account\PrayerController::class, 'pray'])->middleware('throttle:60,1')->name('account.prayer.pray');
    Route::get('/account/appointments', [Account\AppointmentController::class, 'index'])->name('account.appointments');
    Route::post('/account/appointments', [Account\AppointmentController::class, 'store'])->middleware('throttle:10,1')->name('account.appointments.store');
    Route::post('/account/appointments/{appointment}/cancel', [Account\AppointmentController::class, 'cancel'])->name('account.appointments.cancel');
    Route::get('/account/testimonies', [Account\TestimonyController::class, 'index'])->name('account.testimonies');
    Route::post('/account/testimonies', [Account\TestimonyController::class, 'store'])->middleware('throttle:5,1')->name('account.testimonies.store');
    Route::post('/account/testimonies/{testimony}/withdraw', [Account\TestimonyController::class, 'withdraw'])->name('account.testimonies.withdraw');
    Route::post('/testimonies/{testimony}/praise', [TestimonyController::class, 'praise'])->middleware('throttle:30,1')->name('testimonies.praise');
    Route::get('/account/verses', [Account\VerseController::class, 'index'])->name('account.verses');
    Route::get('/account/verses/more', [Account\VerseController::class, 'more'])->middleware('throttle:60,1')->name('account.verses.more');
    Route::get('/account/verses/saved', [Account\VerseController::class, 'saved'])->name('account.verses.saved');
    Route::post('/account/verses/{verse}/save', [Account\VerseController::class, 'save'])->middleware('throttle:60,1')->name('account.verses.save');
    Route::get('/account/permission', [Account\PermissionController::class, 'index'])->name('account.permission');
    Route::post('/account/permission', [Account\PermissionController::class, 'store'])->middleware('throttle:10,1')->name('account.permission.store');
    Route::post('/account/permission/{permission}/cancel', [Account\PermissionController::class, 'cancel'])->name('account.permission.cancel');
    Route::post('/account/tokens/send', [Account\AccountController::class, 'sendTokens'])->middleware('throttle:10,1')->name('account.tokens.send');
});

// The church library (approved members and staff look; members borrow).
Route::middleware(['auth', 'can:join-community'])->prefix('library')->name('library.')->group(function () {
    Route::get('/', [LibraryController::class, 'index'])->name('index');
    Route::get('/{book}', [LibraryController::class, 'show'])->name('show');
    Route::post('/{book}/reserve', [LibraryController::class, 'reserve'])->middleware('throttle:10,1')->name('reserve');
    Route::post('/loans/{loan}/cancel', [LibraryController::class, 'cancel'])->name('cancel');
    Route::post('/loans/{loan}/renew', [LibraryController::class, 'renew'])->name('renew');
});

// The members' community: chat rooms and the Bible quiz (approved members and staff).
Route::middleware(['auth', 'can:join-community'])->prefix('community')->name('community.')->group(function () {
    Route::get('/', [Community\RoomController::class, 'index'])->name('index');
    Route::get('/book-reviews', [Community\BookReviewController::class, 'index'])->name('reviews');
    Route::post('/book-reviews/{book}', [Community\BookReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
    Route::delete('/book-reviews/{review}', [Community\BookReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::get('/quiz/{quiz}', [Community\QuizController::class, 'show'])->name('quiz');
    Route::post('/quiz/{quiz}/start', [Community\QuizController::class, 'start'])->name('quiz.start');
    Route::post('/quiz/{quiz}', [Community\QuizController::class, 'submit'])->name('quiz.submit');
    Route::get('/{room}', [Community\RoomController::class, 'show'])->name('room');
    Route::get('/{room}/updates', [Community\RoomController::class, 'updates'])->middleware('throttle:60,1')->name('updates');
    Route::post('/{room}/messages', [Community\MessageController::class, 'store'])->middleware('throttle:20,1')->name('messages.store');
    Route::middleware('throttle:60,1')->group(function () {
        Route::put('/messages/{message}', [Community\MessageController::class, 'update'])->name('messages.update');
        Route::delete('/messages/{message}', [Community\MessageController::class, 'destroy'])->name('messages.destroy');
        Route::post('/messages/{message}/react', [Community\MessageController::class, 'react'])->name('messages.react');
        Route::post('/messages/{message}/vote', [Community\MessageController::class, 'vote'])->name('messages.vote');
        Route::post('/messages/{message}/report', [Community\MessageController::class, 'report'])->name('messages.report');
    });
});

// First-timer card for visitors (e.g. from a QR code at the door).
Route::get('/welcome', [WelcomeController::class, 'create'])->name('welcome');
Route::post('/welcome', [WelcomeController::class, 'store'])->middleware('throttle:5,1')->name('welcome.store');

// Unit leaders' area: a unit's HOD and assistant (and staff who manage units).
Route::middleware(['auth', 'can:lead-unit,unit'])->prefix('units/{unit}')->name('unit.')->group(function () {
    Route::get('/', [Unit\UnitController::class, 'show'])->name('show');
    Route::get('/members', [Unit\UnitController::class, 'members'])->name('members');
    Route::post('/members', [Unit\UnitController::class, 'addMember'])->name('members.add');
    Route::delete('/members/{member}', [Unit\UnitController::class, 'removeMember'])->name('members.remove');
    Route::post('/members/{member}/training', [Unit\UnitController::class, 'training'])->name('members.training');
    Route::get('/attendance', [Unit\UnitController::class, 'attendance'])->name('attendance');
    Route::get('/permission', [Unit\PermissionController::class, 'index'])->name('permissions');
    Route::post('/permission/{permission}', [Unit\PermissionController::class, 'answer'])->middleware('throttle:30,1')->name('permissions.answer');
    Route::get('/follow-ups', [Unit\FollowUpController::class, 'index'])->name('follow-ups');
    Route::post('/follow-ups/{followUp}', [Unit\FollowUpController::class, 'update'])->middleware('throttle:30,1')->name('follow-ups.update');
    Route::get('/messages', [Unit\UnitController::class, 'messages'])->name('messages');
    Route::post('/messages', [Unit\UnitController::class, 'sendMessage'])->middleware('throttle:10,1')->name('messages.send');
    Route::get('/rota', [Unit\RotaController::class, 'index'])->name('rota');
    Route::post('/rota', [Unit\RotaController::class, 'store'])->name('rota.store');
    Route::delete('/rota/{duty}', [Unit\RotaController::class, 'destroy'])->name('rota.destroy');
    Route::get('/meetings', [Unit\MeetingController::class, 'index'])->name('meetings.index');
    Route::post('/meetings', [Unit\MeetingController::class, 'store'])->name('meetings.store');
    Route::get('/meetings/{meeting}', [Unit\MeetingController::class, 'show'])->name('meetings.show');
    Route::put('/meetings/{meeting}', [Unit\MeetingController::class, 'update'])->name('meetings.update');
    Route::post('/meetings/{meeting}/present', [Unit\MeetingController::class, 'mark'])->name('meetings.mark');
    Route::get('/meetings/{meeting}/screen', [Unit\MeetingController::class, 'screen'])->name('meetings.screen');
    Route::delete('/meetings/{meeting}', [Unit\MeetingController::class, 'destroy'])->name('meetings.destroy');

    Route::middleware('can:manage-welfare,unit')->prefix('welfare')->name('welfare.')->group(function () {
        Route::get('/', [Unit\WelfareController::class, 'index'])->name('index');
        Route::get('/new', [Unit\WelfareController::class, 'create'])->name('create');
        Route::post('/', [Unit\WelfareController::class, 'store'])->name('store');
        Route::get('/celebrations', [Unit\WelfareController::class, 'celebrations'])->name('celebrations');
        Route::get('/packages', [Unit\WelfarePackageController::class, 'index'])->name('packages.index');
        Route::post('/packages', [Unit\WelfarePackageController::class, 'store'])->name('packages.store');
        Route::get('/packages/{package}', [Unit\WelfarePackageController::class, 'show'])->name('packages.show');
        Route::put('/packages/{package}', [Unit\WelfarePackageController::class, 'update'])->name('packages.update');
        Route::get('/packages/{package}/export', [Unit\WelfarePackageController::class, 'export'])->name('packages.export');
        Route::post('/packages/{package}/collect', [Unit\WelfarePackageController::class, 'collect'])->name('packages.collect');
        Route::post('/packages/{package}/applications/{application}', [Unit\WelfarePackageController::class, 'decide'])->name('packages.decide');
        Route::get('/page', [Unit\WelfarePageController::class, 'index'])->name('page');
        Route::put('/page/words', [Unit\WelfarePageController::class, 'words'])->name('page.words');
        Route::post('/page/needs', [Unit\WelfarePageController::class, 'storeNeed'])->name('needs.store');
        Route::put('/page/needs/{need}', [Unit\WelfarePageController::class, 'updateNeed'])->name('needs.update');
        Route::delete('/page/needs/{need}', [Unit\WelfarePageController::class, 'destroyNeed'])->name('needs.destroy');
        Route::post('/page/items', [Unit\WelfarePageController::class, 'storeItem'])->name('items.store');
        Route::put('/page/items/{item}', [Unit\WelfarePageController::class, 'updateItem'])->name('items.update');
        Route::delete('/page/items/{item}', [Unit\WelfarePageController::class, 'destroyItem'])->name('items.destroy');
        Route::post('/page/projects', [Unit\WelfarePageController::class, 'storeProject'])->name('projects.store');
        Route::put('/page/projects/{project}', [Unit\WelfarePageController::class, 'updateProject'])->name('projects.update');
        Route::delete('/page/projects/{project}', [Unit\WelfarePageController::class, 'destroyProject'])->name('projects.destroy');
        Route::get('/responses', [Unit\WelfarePageController::class, 'responses'])->name('responses');
        Route::post('/responses/{response}', [Unit\WelfarePageController::class, 'respond'])->name('respond');
        Route::get('/export', [Unit\WelfareController::class, 'export'])->name('export');
        Route::get('/{case}', [Unit\WelfareController::class, 'show'])->name('show');
        Route::put('/{case}', [Unit\WelfareController::class, 'update'])->name('update');
        Route::post('/{case}/act', [Unit\WelfareController::class, 'act'])->name('act');
        Route::post('/{case}/pay', [Unit\WelfareController::class, 'pay'])->name('pay');
        Route::post('/{case}/log', [Unit\WelfareController::class, 'note'])->name('note');
    });
});
// The Training unit: the HOD and assistant run classes; its members teach and take the register.
Route::middleware(['auth', 'can:teach,unit'])->prefix('units/{unit}/training')->name('unit.training.')->group(function () {
    Route::get('/', [Unit\TrainingController::class, 'index'])->name('index');
    Route::middleware('can:manage-training,unit')->group(function () {
        Route::get('/courses', [Unit\TrainingController::class, 'courses'])->name('courses');
        Route::post('/courses', [Unit\TrainingController::class, 'storeCourse'])->name('courses.store');
        Route::put('/courses/{course}', [Unit\TrainingController::class, 'updateCourse'])->name('courses.update');
        Route::get('/needs', [Unit\TrainingController::class, 'needs'])->name('needs');
        Route::get('/report', [Unit\TrainingController::class, 'report'])->middleware('throttle:20,1')->name('report');
        Route::get('/classes/new', [Unit\TrainingController::class, 'create'])->name('create');
        Route::post('/classes', [Unit\TrainingController::class, 'store'])->name('store');
        Route::get('/classes/{class}/edit', [Unit\TrainingController::class, 'edit'])->name('edit');
        Route::put('/classes/{class}', [Unit\TrainingController::class, 'update'])->name('update');
        Route::delete('/classes/{class}', [Unit\TrainingController::class, 'destroy'])->name('destroy');
        Route::post('/classes/{class}/status', [Unit\TrainingController::class, 'status'])->name('status');
        Route::post('/classes/{class}/students', [Unit\TrainingController::class, 'enrol'])->name('enrol');
        Route::post('/classes/{class}/results', [Unit\TrainingController::class, 'results'])->name('results');
        Route::post('/classes/{class}/sessions', [Unit\TrainingController::class, 'storeSession'])->name('sessions.store');
        Route::put('/sessions/{session}', [Unit\TrainingController::class, 'updateSession'])->name('sessions.update');
        Route::delete('/sessions/{session}', [Unit\TrainingController::class, 'destroySession'])->name('sessions.destroy');
    });
    Route::get('/classes/{class}', [Unit\TrainingController::class, 'show'])->name('show');
    Route::get('/classes/{class}/attendance', [Unit\TrainingController::class, 'attendance'])->name('attendance');
    Route::get('/classes/{class}/attendance.xlsx', [Unit\TrainingController::class, 'attendanceExcel'])->middleware('throttle:20,1')->name('attendance.excel');
    Route::get('/sessions/{session}/register', [Unit\TrainingController::class, 'register'])->name('register');
    Route::post('/sessions/{session}/register', [Unit\TrainingController::class, 'saveRegister'])->name('register.save');
});
// The media unit's tools: equipment, service setup and streaming, social media.
Route::middleware(['auth', 'can:media-team,unit'])->prefix('units/{unit}/media')->name('unit.')->group(function () {
    Route::get('/equipment', [Unit\EquipmentController::class, 'index'])->name('equipment.index');
    Route::post('/equipment/{equipment}/report', [Unit\EquipmentController::class, 'report'])->name('equipment.report');
    Route::get('/setup', [Unit\SetupController::class, 'index'])->name('setup.index');
    Route::get('/setup/{service}', [Unit\SetupController::class, 'show'])->name('setup.show');
    Route::post('/setup/tasks/{task}/toggle', [Unit\SetupController::class, 'toggleTask'])->name('setup.tasks.toggle');
    Route::get('/social', [Unit\SocialController::class, 'index'])->name('social.index');
    Route::post('/social', [Unit\SocialController::class, 'store'])->name('social.store');
    Route::get('/social/{post}', [Unit\SocialController::class, 'show'])->name('social.show');
    Route::post('/social/{post}/act', [Unit\SocialController::class, 'act'])->name('social.act');
    Route::delete('/social/{post}', [Unit\SocialController::class, 'destroy'])->name('social.destroy');

    Route::get('/requests', [Unit\MediaRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/{mediaRequest}', [Unit\MediaRequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{mediaRequest}/assign', [Unit\MediaRequestController::class, 'assign'])->name('requests.assign');
    Route::post('/requests/{mediaRequest}/deliver', [Unit\MediaRequestController::class, 'deliver'])->name('requests.deliver');
    Route::post('/requests/{mediaRequest}/comments', [Unit\MediaRequestController::class, 'comment'])->middleware('throttle:20,1')->name('requests.comment');
    Route::get('/birthdays', [Unit\BirthdayController::class, 'index'])->name('birthdays.index');
    Route::get('/birthdays/preview.png', [Unit\BirthdayController::class, 'preview'])->middleware('throttle:60,1')->name('birthdays.preview');
    Route::get('/birthdays/{member}/card.png', [Unit\BirthdayController::class, 'card'])->middleware('throttle:60,1')->name('birthdays.card');
    Route::post('/birthdays/{member}/photo', [Unit\BirthdayController::class, 'photo'])->name('birthdays.photo');
    Route::post('/birthdays/{member}/social', [Unit\BirthdayController::class, 'social'])->name('birthdays.social');
    Route::get('/studio', [Unit\StudioController::class, 'index'])->name('studio.index');
    Route::post('/studio/scene', [Unit\StudioController::class, 'scene'])->name('studio.scene');
    Route::post('/studio/caption', [Unit\StudioController::class, 'caption'])->name('studio.caption');
    Route::post('/studio/scripture', [Unit\StudioController::class, 'scripture'])->name('studio.scripture');
    Route::post('/studio/ticker', [Unit\StudioController::class, 'ticker'])->name('studio.ticker');
    Route::post('/studio/logo', [Unit\StudioController::class, 'logo'])->name('studio.logo');
    Route::post('/studio/clear', [Unit\StudioController::class, 'clear'])->name('studio.clear');
    Route::delete('/studio/presets/{preset}', [Unit\StudioController::class, 'destroyPreset'])->name('studio.presets.destroy');
    Route::post('/studio/guests', [Unit\StudioController::class, 'storeGuest'])->name('studio.guests.store');
    Route::delete('/studio/guests/{guest}', [Unit\StudioController::class, 'destroyGuest'])->name('studio.guests.destroy');
    Route::get('/library', [Unit\LibraryController::class, 'index'])->name('library.index');
    Route::post('/library', [Unit\LibraryController::class, 'upload'])->name('library.upload');
    Route::post('/library/links', [Unit\LibraryController::class, 'link'])->name('library.link');
    Route::put('/library/{file}', [Unit\LibraryController::class, 'update'])->name('library.update');
    Route::delete('/library/{file}', [Unit\LibraryController::class, 'destroy'])->name('library.destroy');
    Route::middleware('can:lead-media,unit')->group(function () {
        Route::post('/studio/regenerate', [Unit\StudioController::class, 'regenerate'])->name('studio.regenerate');
        Route::put('/birthdays/template', [Unit\BirthdayController::class, 'updateTemplate'])->name('birthdays.template');
        Route::post('/birthdays/designs', [Unit\BirthdayController::class, 'storeDesign'])->name('birthdays.designs.store');
        Route::get('/birthdays/designs/{design}', [Unit\BirthdayController::class, 'editDesign'])->name('birthdays.designs.edit');
        Route::put('/birthdays/designs/{design}', [Unit\BirthdayController::class, 'updateDesign'])->name('birthdays.designs.update');
        Route::delete('/birthdays/designs/{design}', [Unit\BirthdayController::class, 'destroyDesign'])->name('birthdays.designs.destroy');
        Route::post('/requests/{mediaRequest}/decline', [Unit\MediaRequestController::class, 'decline'])->name('requests.decline');
        Route::post('/requests/{mediaRequest}/close', [Unit\MediaRequestController::class, 'close'])->name('requests.close');
        Route::post('/library/folders', [Unit\LibraryController::class, 'storeFolder'])->name('library.folders.store');
        Route::put('/library/folders/{folder}', [Unit\LibraryController::class, 'updateFolder'])->name('library.folders.update');
        Route::delete('/library/folders/{folder}', [Unit\LibraryController::class, 'destroyFolder'])->name('library.folders.destroy');
        Route::post('/equipment', [Unit\EquipmentController::class, 'store'])->name('equipment.store');
        Route::put('/equipment/{equipment}', [Unit\EquipmentController::class, 'update'])->name('equipment.update');
        Route::post('/equipment/{equipment}/out', [Unit\EquipmentController::class, 'checkOut'])->name('equipment.out');
        Route::post('/equipment/{equipment}/in', [Unit\EquipmentController::class, 'checkIn'])->name('equipment.in');
        Route::post('/issues/{issue}/fixed', [Unit\EquipmentController::class, 'resolve'])->name('equipment.resolve');
        Route::put('/setup/{service}', [Unit\SetupController::class, 'update'])->name('setup.update');
        Route::put('/setup/{service}/tool', [Unit\SetupController::class, 'tool'])->name('setup.tool');
        Route::post('/setup/{service}/tasks', [Unit\SetupController::class, 'addTask'])->name('setup.tasks.store');
        Route::put('/setup/tasks/{task}', [Unit\SetupController::class, 'assignTask'])->name('setup.tasks.assign');
        Route::post('/setup/{service}/live', [Unit\SetupController::class, 'goLive'])->name('setup.live');
        Route::post('/setup/{service}/end', [Unit\SetupController::class, 'endLive'])->name('setup.end');
        Route::put('/checklist', [Unit\SetupController::class, 'checklist'])->name('setup.checklist');
        Route::post('/streams', [Unit\SetupController::class, 'storeDestination'])->name('streams.store');
        Route::put('/streams/{destination}', [Unit\SetupController::class, 'updateDestination'])->name('streams.update');
        Route::delete('/streams/{destination}', [Unit\SetupController::class, 'destroyDestination'])->name('streams.destroy');
        Route::get('/streams/{destination}/key', [Unit\SetupController::class, 'revealKey'])->name('streams.key');
        Route::post('/youtube/connect', [Unit\YouTubeController::class, 'connect'])->name('youtube.connect');
        Route::delete('/youtube', [Unit\YouTubeController::class, 'disconnect'])->name('youtube.disconnect');
        Route::post('/setup/{service}/youtube', [Unit\YouTubeController::class, 'create'])->name('youtube.create');
        Route::put('/setup/{service}/youtube', [Unit\YouTubeController::class, 'push'])->name('youtube.push');
        Route::delete('/setup/{service}/youtube', [Unit\YouTubeController::class, 'destroy'])->name('youtube.destroy');
    });
});

// Asking the media unit for something: unit heads and staff.
Route::middleware(['auth', 'can:request-media'])->prefix('media-requests')->name('media-requests.')->group(function () {
    Route::get('/', [MediaRequestController::class, 'index'])->name('index');
    Route::post('/', [MediaRequestController::class, 'store'])->middleware('throttle:10,1')->name('store');
});
Route::middleware('auth')->prefix('media-requests')->name('media-requests.')->group(function () {
    Route::get('/{mediaRequest}', [MediaRequestController::class, 'show'])->name('show');
    Route::post('/{mediaRequest}/comments', [MediaRequestController::class, 'comment'])->middleware('throttle:20,1')->name('comment');
    Route::post('/{mediaRequest}/respond', [MediaRequestController::class, 'respond'])->name('respond');
});
// The live studio overlay for OBS: no sign-in, a secret link instead.
Route::get('/studio/overlay/{token}', [StudioOverlayController::class, 'show'])->middleware('throttle:60,1')->name('studio.overlay');
Route::get('/studio/overlay/{token}/state', [StudioOverlayController::class, 'state'])->middleware('throttle:600,1')->name('studio.overlay.state');
// Library files and request attachments, only to those allowed to see them.
Route::get('/media-files/{file}/{mode}', [MediaFileController::class, 'show'])->middleware('auth')->whereIn('mode', ['view', 'download', 'thumb'])->name('media-files.show');

// Google sends the media leader back here after YouTube sign-in (register this address in Google Cloud).
Route::get('/youtube/callback', [Unit\YouTubeController::class, 'callback'])->middleware('auth')->name('youtube.callback');

Route::post('/meetings/{meeting}/check-in', [Unit\MeetingController::class, 'checkIn'])->middleware(['auth', 'throttle:10,1'])->name('meetings.check-in');

// Contact and legal pages.
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::view('/terms', 'pages.terms')->name('terms');

// Paystack: the payer's return and Paystack's signed notifications (no CSRF token on the webhook).
Route::get('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');
Route::post('/webhooks/paystack', [PaymentController::class, 'webhook'])->name('webhooks.paystack');

// Church admin. The first administrator is created with `php artisan admin:create`; they add other staff in Settings & roles.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'can:access-admin'])->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('/help', Admin\HelpController::class)->name('help');

        Route::middleware('can:manage,"members"')->group(function () {
            Route::get('/members/export', [Admin\MemberController::class, 'export'])->name('members.export');
            Route::post('/members/import', [Admin\MemberController::class, 'import'])->name('members.import');
            Route::post('/members/{member}/approve', [Admin\MemberController::class, 'approve'])->name('members.approve');
            Route::post('/members/{member}/rank', [Admin\MemberController::class, 'rank'])->name('members.rank');
            Route::post('/members/{member}/login-link', [Admin\MemberController::class, 'inviteLogin'])->middleware('throttle:20,1')->name('members.login.invite');
            Route::post('/members/{member}/temporary-password', [Admin\MemberController::class, 'temporaryPassword'])->middleware('throttle:20,1')->name('members.login.temporary');
            Route::post('/members/login-links', [Admin\MemberController::class, 'inviteAll'])->middleware('throttle:3,1')->name('members.login.invite-all');
            Route::resource('members', Admin\MemberController::class);
        });

        Route::middleware('can:manage,"attendance"')->group(function () {
            Route::get('/attendance', [Admin\AttendanceController::class, 'index'])->name('attendance.index');
            Route::post('/attendance', [Admin\AttendanceController::class, 'store'])->name('attendance.store');
            Route::get('/attendance/{service}', [Admin\AttendanceController::class, 'show'])->name('attendance.show');
            Route::get('/attendance/{service}/screen', [Admin\AttendanceController::class, 'screen'])->name('attendance.screen');
            Route::put('/attendance/{service}', [Admin\AttendanceController::class, 'update'])->name('attendance.update');
            Route::post('/attendance/{service}/present', [Admin\AttendanceController::class, 'mark'])->name('attendance.mark');
            Route::delete('/attendance/{service}', [Admin\AttendanceController::class, 'destroy'])->name('attendance.destroy');

            Route::get('/first-timers', [Admin\FirstTimerController::class, 'index'])->name('first-timers.index');
            Route::get('/first-timers/export', [Admin\FirstTimerController::class, 'export'])->name('first-timers.export');
            Route::post('/first-timers', [Admin\FirstTimerController::class, 'store'])->name('first-timers.store');
            Route::post('/first-timers/{firstTimer}/follow-up', [Admin\FirstTimerController::class, 'followUp'])->name('first-timers.follow-up');
            Route::post('/first-timers/{firstTimer}/register', [Admin\FirstTimerController::class, 'addToRegister'])->middleware('can:manage,"members"')->name('first-timers.register');
            Route::delete('/first-timers/{firstTimer}', [Admin\FirstTimerController::class, 'destroy'])->name('first-timers.destroy');
        });

        Route::middleware('can:manage,"care"')->group(function () {
            Route::get('/care', [Admin\CareController::class, 'index'])->name('care.index');
            Route::post('/care', [Admin\CareController::class, 'store'])->name('care.store');
            Route::post('/care/{followUp}/assign', [Admin\CareController::class, 'assign'])->name('care.assign');
            Route::post('/care/{followUp}/done', [Admin\CareController::class, 'complete'])->name('care.complete');
            Route::get('/visits', [Admin\VisitController::class, 'index'])->name('visits.index');
            Route::post('/visits', [Admin\VisitController::class, 'store'])->name('visits.store');
            Route::put('/visits/{visit}', [Admin\VisitController::class, 'update'])->name('visits.update');
            Route::post('/visits/{visit}/done', [Admin\VisitController::class, 'complete'])->name('visits.complete');
            Route::post('/visits/{visit}/cancel', [Admin\VisitController::class, 'cancel'])->name('visits.cancel');
        });

        // Pastors reach welfare cases through the welfare unit's area.
        Route::get('/welfare', [Admin\UnitController::class, 'welfare'])->middleware('can:manage,"welfare"')->name('welfare');

        Route::middleware('can:manage,"empowerment"')->prefix('empowerment')->name('empowerment.')->group(function () {
            Route::get('/', [Admin\EmpowermentController::class, 'index'])->name('index');
            Route::post('/', [Admin\EmpowermentController::class, 'store'])->name('store');
            Route::get('/{programme}', [Admin\EmpowermentController::class, 'show'])->name('show');
            Route::get('/{programme}/settings', [Admin\EmpowermentController::class, 'edit'])->name('edit');
            Route::post('/{programme}/settings', [Admin\EmpowermentController::class, 'update'])->name('update');
            Route::put('/{programme}/choices', [Admin\EmpowermentController::class, 'tracks'])->name('tracks');
            Route::put('/{programme}/form', [Admin\EmpowermentController::class, 'questions'])->name('questions');
            Route::delete('/{programme}', [Admin\EmpowermentController::class, 'destroy'])->name('destroy');
            Route::get('/{programme}/export', [Admin\EmpowermentController::class, 'export'])->name('export');
            Route::post('/{programme}/bulk', [Admin\EmpowermentController::class, 'bulk'])->name('bulk');
            Route::get('/{programme}/applications/{application}', [Admin\EmpowermentController::class, 'application'])->name('application');
            Route::post('/{programme}/applications/{application}', [Admin\EmpowermentController::class, 'decide'])->name('decide');
        });

        // Reports to Excel: administrators and the pastor in charge.
        Route::middleware('can:run-reports')->group(function () {
            Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/{report}', [Admin\ReportController::class, 'download'])->middleware('throttle:20,1')->name('reports.download');
        });

        // Any staff member can register a first-timer or a new member.
        Route::get('/register', [Admin\RegisterController::class, 'index'])->name('register.index');
        Route::post('/register/first-timer', [Admin\RegisterController::class, 'firstTimer'])->middleware('throttle:30,1')->name('register.first-timer');
        Route::post('/register/member', [Admin\RegisterController::class, 'member'])->middleware('throttle:30,1')->name('register.member');

        Route::middleware('can:manage,"units"')->group(function () {
            Route::get('/units', [Admin\UnitController::class, 'index'])->name('units.index');
            Route::post('/units', [Admin\UnitController::class, 'storeUnit'])->name('units.store');
            Route::put('/units/{unit}', [Admin\UnitController::class, 'updateUnit'])->name('units.update');
            Route::delete('/units/{unit}', [Admin\UnitController::class, 'destroyUnit'])->name('units.destroy');
            Route::post('/unit-requests/{unitRequest}/approve', [Admin\UnitController::class, 'approveRequest'])->name('unit-requests.approve');
            Route::post('/unit-requests/{unitRequest}/decline', [Admin\UnitController::class, 'declineRequest'])->name('unit-requests.decline');
            Route::post('/fellowships', [Admin\UnitController::class, 'storeFellowship'])->name('fellowships.store');
            Route::put('/fellowships/{fellowship}', [Admin\UnitController::class, 'updateFellowship'])->name('fellowships.update');
            Route::delete('/fellowships/{fellowship}', [Admin\UnitController::class, 'destroyFellowship'])->name('fellowships.destroy');
        });

        Route::middleware('can:manage,"finance"')->group(function () {
            Route::get('/finance', [Admin\FinanceController::class, 'index'])->name('finance.index');
            Route::get('/church-needs', [Admin\ChurchNeedController::class, 'index'])->name('church-needs.index');
            Route::post('/church-needs', [Admin\ChurchNeedController::class, 'store'])->name('church-needs.store');
            Route::put('/church-needs/{need}', [Admin\ChurchNeedController::class, 'update'])->name('church-needs.update');
            Route::delete('/church-needs/{need}', [Admin\ChurchNeedController::class, 'destroy'])->name('church-needs.destroy');
            Route::post('/church-needs/offers/{pledge}', [Admin\ChurchNeedController::class, 'pledge'])->name('church-needs.pledge');
            Route::get('/finance/export', [Admin\FinanceController::class, 'export'])->name('finance.export');
            Route::post('/finance/gifts', [Admin\FinanceController::class, 'storeGift'])->name('gifts.store');
            Route::delete('/finance/gifts/{gift}', [Admin\FinanceController::class, 'destroyGift'])->name('gifts.destroy');
            Route::post('/finance/funds', [Admin\FinanceController::class, 'storeFund'])->name('funds.store');
            Route::put('/finance/funds/{fund}', [Admin\FinanceController::class, 'updateFund'])->name('funds.update');
            Route::post('/finance/accounts', [Admin\FinanceController::class, 'storeAccount'])->name('accounts.store');
            Route::put('/finance/accounts/{account}', [Admin\FinanceController::class, 'updateAccount'])->name('accounts.update');
            Route::delete('/finance/accounts/{account}', [Admin\FinanceController::class, 'destroyAccount'])->name('accounts.destroy');
        });

        // Every staff member records money in and out; finance and pastors confirm it.
        Route::get('/money', [Admin\MoneyController::class, 'index'])->name('money.index');
        Route::post('/money/income', [Admin\MoneyController::class, 'storeIncome'])->middleware('throttle:30,1')->name('money.income.store');
        Route::post('/expenses', [Admin\ExpenseController::class, 'store'])->middleware('throttle:30,1')->name('expenses.store');

        Route::middleware('can:manage,"outreach"')->prefix('outreach')->name('outreach.')->group(function () {
            Route::get('/', [Admin\OutreachController::class, 'index'])->name('index');
            Route::get('/contacts', [Admin\OutreachController::class, 'contacts'])->name('contacts');
            Route::get('/reach', [Admin\OutreachController::class, 'reach'])->middleware('throttle:120,1')->name('reach');
            Route::get('/new', [Admin\OutreachController::class, 'create'])->name('create');
            Route::post('/', [Admin\OutreachController::class, 'store'])->middleware('throttle:30,1')->name('store');
            Route::get('/{campaign}', [Admin\OutreachController::class, 'show'])->name('show');
            Route::get('/{campaign}/edit', [Admin\OutreachController::class, 'edit'])->name('edit');
            Route::put('/{campaign}', [Admin\OutreachController::class, 'update'])->middleware('throttle:30,1')->name('update');
            Route::post('/{campaign}/cancel', [Admin\OutreachController::class, 'cancel'])->name('cancel');
            Route::delete('/{campaign}', [Admin\OutreachController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('can:manage,"reminders"')->prefix('reminders')->name('reminders.')->group(function () {
            Route::get('/', [Admin\ReminderController::class, 'index'])->name('index');
            Route::put('/{kind}', [Admin\ReminderController::class, 'update'])->name('update');
            Route::post('/{kind}/test', [Admin\ReminderController::class, 'test'])->middleware('throttle:6,1')->name('test');
        });

        Route::middleware('can:manage,"expenses"')->group(function () {
            Route::get('/income', [Admin\IncomeController::class, 'index'])->name('income.index');
            Route::get('/income/export', [Admin\IncomeController::class, 'export'])->name('income.export');
            Route::get('/income/{income}/receipt', [Admin\IncomeController::class, 'receipt'])->name('income.receipt');
            Route::post('/income/{income}/confirm', [Admin\IncomeController::class, 'confirm'])->name('income.confirm');
            Route::post('/income/{income}/decline', [Admin\IncomeController::class, 'decline'])->name('income.decline');
            Route::post('/money-categories', [Admin\IncomeController::class, 'storeCategory'])->name('money-categories.store');
            Route::put('/money-categories/{category}', [Admin\IncomeController::class, 'updateCategory'])->name('money-categories.update');
            Route::get('/expenses', [Admin\ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('/expenses/export', [Admin\ExpenseController::class, 'export'])->name('expenses.export');
            Route::get('/expenses/{expense}/receipt', [Admin\ExpenseController::class, 'receipt'])->name('expenses.receipt');
            Route::post('/expenses/{expense}/approve', [Admin\ExpenseController::class, 'approve'])->name('expenses.approve');
            Route::post('/expenses/{expense}/decline', [Admin\ExpenseController::class, 'decline'])->name('expenses.decline');
            Route::put('/budgets', [Admin\ExpenseController::class, 'budgets'])->name('budgets.update');
        });

        Route::middleware('can:manage,"permissions"')->group(function () {
            Route::get('/permissions', [Admin\PermissionController::class, 'index'])->name('permissions.index');
            Route::post('/permissions/{permission}', [Admin\PermissionController::class, 'answer'])->middleware('throttle:30,1')->name('permissions.answer');
        });
        Route::middleware('can:manage,"appointments"')->prefix('appointments')->name('appointments.')->group(function () {
            Route::get('/', [Admin\AppointmentController::class, 'index'])->name('index');
            Route::get('/hours', [Admin\AppointmentController::class, 'hours'])->name('hours');
            Route::post('/hours', [Admin\AppointmentController::class, 'storeHour'])->name('hours.store');
            Route::delete('/hours/{hour}', [Admin\AppointmentController::class, 'destroyHour'])->name('hours.destroy');
            Route::post('/time-off', [Admin\AppointmentController::class, 'storeTimeOff'])->name('time-off.store');
            Route::delete('/time-off/{timeOff}', [Admin\AppointmentController::class, 'destroyTimeOff'])->name('time-off.destroy');
            Route::post('/{appointment}/confirm', [Admin\AppointmentController::class, 'confirm'])->name('confirm');
            Route::post('/{appointment}/decline', [Admin\AppointmentController::class, 'decline'])->name('decline');
            Route::post('/{appointment}/finish', [Admin\AppointmentController::class, 'finish'])->name('finish');
        });
        Route::middleware('can:manage,"library"')->prefix('library')->name('library.')->group(function () {
            Route::get('/', [Admin\LibraryController::class, 'desk'])->name('desk');
            Route::get('/books', [Admin\LibraryController::class, 'books'])->name('books');
            Route::get('/books/new', [Admin\LibraryController::class, 'create'])->name('books.create');
            Route::post('/books', [Admin\LibraryController::class, 'store'])->name('books.store');
            Route::get('/books/{book}/edit', [Admin\LibraryController::class, 'edit'])->name('books.edit');
            Route::put('/books/{book}', [Admin\LibraryController::class, 'update'])->name('books.update');
            Route::post('/loans/{loan}/lend', [Admin\LibraryController::class, 'lend'])->name('lend');
            Route::post('/loans/{loan}/receive', [Admin\LibraryController::class, 'receive'])->name('receive');
            Route::post('/loans/{loan}/extend', [Admin\LibraryController::class, 'extend'])->name('extend');
            Route::post('/loans/{loan}/cancel', [Admin\LibraryController::class, 'cancel'])->name('cancel');
        });
        Route::middleware('can:manage,"feedback"')->prefix('feedback')->name('feedback.')->group(function () {
            Route::get('/', [Admin\FeedbackController::class, 'index'])->name('index');
            Route::get('/services/{service}', [Admin\FeedbackController::class, 'service'])->name('service');
            Route::post('/suggestions/{suggestion}', [Admin\FeedbackController::class, 'respond'])->name('respond');
        });
        Route::middleware('can:manage,"testimonies"')->prefix('testimonies')->name('testimonies.')->group(function () {
            Route::get('/', [Admin\TestimonyController::class, 'index'])->name('index');
            Route::put('/{testimony}', [Admin\TestimonyController::class, 'update'])->name('update');
            Route::post('/{testimony}/decline', [Admin\TestimonyController::class, 'decline'])->name('decline');
            Route::post('/{testimony}/unpublish', [Admin\TestimonyController::class, 'unpublish'])->name('unpublish');
        });
        Route::middleware('can:manage,"prayer"')->group(function () {
            Route::get('/prayer-requests', [Admin\PrayerRequestController::class, 'index'])->name('prayer-requests.index');
            Route::patch('/prayer-requests/{prayerRequest}', [Admin\PrayerRequestController::class, 'update'])->name('prayer-requests.update');
            Route::delete('/prayer-requests/{prayerRequest}', [Admin\PrayerRequestController::class, 'destroy'])->name('prayer-requests.destroy');
            Route::post('/prayer-requests/{prayerRequest}/reply', [Admin\PrayerRequestController::class, 'reply'])->name('prayer-requests.reply');
            Route::post('/prayer-requests/{prayerRequest}/off-wall', [Admin\PrayerRequestController::class, 'offWall'])->name('prayer-requests.off-wall');
        });

        Route::middleware('can:manage,"subscribers"')->group(function () {
            Route::get('/subscribers', [Admin\SubscriberController::class, 'index'])->name('subscribers.index');
            Route::get('/subscribers/export', [Admin\SubscriberController::class, 'export'])->name('subscribers.export');
            Route::get('/subscribers/preview', [Admin\SubscriberController::class, 'preview'])->name('subscribers.preview');
            Route::post('/subscribers/send', [Admin\SubscriberController::class, 'send'])->name('subscribers.send');
            Route::delete('/subscribers/{subscriber}', [Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');
        });

        Route::middleware('can:manage,"content"')->group(function () {
            Route::get('/content', Admin\ContentController::class)->name('content');
            Route::get('/verses', [Admin\VerseController::class, 'index'])->name('verses.index');
            Route::post('/verses', [Admin\VerseController::class, 'store'])->name('verses.store');
            Route::put('/verses/{verse}', [Admin\VerseController::class, 'update'])->name('verses.update');
            Route::post('/verses/{verse}/toggle', [Admin\VerseController::class, 'toggle'])->name('verses.toggle');
            Route::resource('announcements', Admin\AnnouncementController::class)->only(['store', 'edit', 'update', 'destroy']);
            Route::get('/announcements/{announcement}/send', [Admin\BroadcastController::class, 'create'])->name('announcements.send');
            Route::post('/announcements/{announcement}/send', [Admin\BroadcastController::class, 'store'])->middleware('throttle:10,1')->name('announcements.send.store');
            Route::post('/declarations', [Admin\DeclarationController::class, 'store'])->name('declarations.store');
            Route::put('/banner', [Admin\BannerController::class, 'update'])->name('banner.update');
            Route::get('/pages/{page}', [Admin\PageContentController::class, 'edit'])->whereIn('page', ['about', 'home'])->name('pages.edit');
            Route::put('/pages/{page}', [Admin\PageContentController::class, 'update'])->whereIn('page', ['about', 'home'])->name('pages.update');
        });

        Route::middleware('can:manage,"blog"')->group(function () {
            Route::post('/posts/images', [Admin\PostController::class, 'upload'])->name('posts.upload');
            Route::get('/posts/{post}/preview', [Admin\PostController::class, 'preview'])->name('posts.preview');
            Route::post('/posts/{post}/approve', [Admin\PostController::class, 'approve'])->name('posts.approve');
            Route::post('/posts/{post}/send-back', [Admin\PostController::class, 'sendBack'])->name('posts.send-back');
            Route::resource('posts', Admin\PostController::class)->except('show');
        });

        Route::middleware('can:manage,"community"')->prefix('community')->name('community.')->group(function () {
            Route::get('/', [Admin\CommunityController::class, 'index'])->name('index');
            Route::post('/reports/{report}', [Admin\CommunityController::class, 'resolve'])->name('reports.resolve');
            Route::post('/members/{user}/mute', [Admin\CommunityController::class, 'muteUser'])->name('mute');
            Route::delete('/members/{user}/mute', [Admin\CommunityController::class, 'unmute'])->name('unmute');
            Route::post('/rooms', [Admin\CommunityController::class, 'storeRoom'])->name('rooms.store');
            Route::put('/rooms/{room:id}', [Admin\CommunityController::class, 'updateRoom'])->name('rooms.update');
            Route::delete('/rooms/{room:id}', [Admin\CommunityController::class, 'destroyRoom'])->name('rooms.destroy');
            Route::get('/quizzes/new', [Admin\CommunityController::class, 'createQuiz'])->name('quizzes.create');
            Route::post('/quizzes', [Admin\CommunityController::class, 'storeQuiz'])->name('quizzes.store');
            Route::get('/quizzes/{quiz}', [Admin\CommunityController::class, 'editQuiz'])->name('quizzes.edit');
            Route::put('/quizzes/{quiz}', [Admin\CommunityController::class, 'updateQuiz'])->name('quizzes.update');
            Route::delete('/quizzes/{quiz}', [Admin\CommunityController::class, 'destroyQuiz'])->name('quizzes.destroy');
        });

        Route::get('/tokens', [Admin\TokenController::class, 'index'])->middleware('can:manage,"tokens"')->name('tokens.index');
        // Only the pastor in charge (super admin) moves or creates tokens, or changes the rules.
        Route::middleware('can:manage-treasury')->prefix('tokens')->name('tokens.')->group(function () {
            Route::post('/mint', [Admin\TokenController::class, 'mint'])->name('mint');
            Route::post('/burn', [Admin\TokenController::class, 'burn'])->name('burn');
            Route::post('/award', [Admin\TokenController::class, 'award'])->name('award');
            Route::post('/members/{member}/freeze', [Admin\TokenController::class, 'freeze'])->name('freeze');
            Route::put('/settings', [Admin\TokenController::class, 'settings'])->name('settings');
        });

        Route::middleware('can:manage,"gallery"')->prefix('gallery')->name('gallery.')->group(function () {
            Route::get('/', [Admin\GalleryController::class, 'index'])->name('index');
            Route::post('/', [Admin\GalleryController::class, 'store'])->name('store');
            Route::get('/{album}', [Admin\GalleryController::class, 'edit'])->name('edit');
            Route::put('/{album}', [Admin\GalleryController::class, 'update'])->name('update');
            Route::delete('/{album}', [Admin\GalleryController::class, 'destroy'])->name('destroy');
            Route::post('/{album}/photos', [Admin\GalleryController::class, 'upload'])->name('upload');
            Route::post('/{album}/videos', [Admin\GalleryController::class, 'video'])->name('video');
            Route::put('/{album}/items', [Admin\GalleryController::class, 'items'])->name('items');
            Route::delete('/{album}/items/{item}', [Admin\GalleryController::class, 'destroyItem'])->name('items.destroy');
        });

        Route::middleware('can:manage,"notices"')->group(function () {
            Route::get('/notices', [Admin\NoticeController::class, 'index'])->name('notices.index');
            Route::post('/notices/{notice}/approve', [Admin\NoticeController::class, 'approve'])->name('notices.approve');
            Route::post('/notices/{notice}/reject', [Admin\NoticeController::class, 'reject'])->name('notices.reject');
        });

        Route::middleware('can:manage,"sermons"')->group(function () {
            Route::post('/sermons/live', [Admin\SermonController::class, 'live'])->name('sermons.live');
            Route::post('/series', [Admin\SermonController::class, 'storeSeries'])->name('series.store');
            Route::put('/series/{series}', [Admin\SermonController::class, 'updateSeries'])->name('series.update');
            Route::delete('/series/{series}', [Admin\SermonController::class, 'destroySeries'])->name('series.destroy');
            Route::resource('sermons', Admin\SermonController::class)->except('show');
        });

        Route::middleware('can:manage,"events"')->group(function () {
            Route::get('/events/{event}/attendees.csv', [Admin\EventController::class, 'export'])->name('events.export');
            Route::resource('events', Admin\EventController::class);
            Route::get('/tickets', [Admin\TicketController::class, 'lookup'])->name('tickets.lookup');
            Route::get('/tickets/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
            Route::post('/tickets/{ticket}/check-in', [Admin\TicketController::class, 'checkIn'])->name('tickets.check-in');
        });

        Route::middleware('can:manage,"market"')->group(function () {
            Route::get('/market', [Admin\MarketController::class, 'index'])->name('market.index');
            Route::get('/market/subscriptions.csv', [Admin\MarketController::class, 'export'])->name('market.export');
            Route::post('/market/plans', [Admin\MarketController::class, 'plans'])->name('market.plans');
            Route::post('/market/coupons', [Admin\MarketController::class, 'storeCoupon'])->name('market.coupons.store');
            Route::post('/market/coupons/{coupon}/toggle', [Admin\MarketController::class, 'toggleCoupon'])->name('market.coupons.toggle');
            Route::post('/market/shops/{shop}/approve', [Admin\MarketController::class, 'approve'])->name('market.approve');
            Route::post('/market/shops/{shop}/decline', [Admin\MarketController::class, 'decline'])->name('market.decline');
            Route::post('/market/shops/{shop}/suspend', [Admin\MarketController::class, 'toggleSuspend'])->name('market.suspend');
        });

        Route::middleware('can:manage,"messages"')->group(function () {
            Route::get('/messages', [Admin\ContactMessageController::class, 'index'])->name('messages.index');
            Route::patch('/messages/{message}', [Admin\ContactMessageController::class, 'update'])->name('messages.update');
            Route::delete('/messages/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('messages.destroy');
        });

        Route::middleware('can:manage,"settings"')->group(function () {
            Route::get('/demo-data', [Admin\DemoDataController::class, 'show'])->name('demo-data');
            Route::delete('/demo-data', [Admin\DemoDataController::class, 'clear'])->middleware('throttle:5,1')->name('demo-data.clear');
            Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::get('/settings/server', fn (ServerCheck $check) => view('admin.server', ['checks' => collect($check->run())]))->name('server');
            Route::post('/staff', [Admin\StaffController::class, 'store'])->name('staff.store');
            Route::patch('/staff/{user}', [Admin\StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{user}', [Admin\StaffController::class, 'destroy'])->name('staff.destroy');
        });
    });
});
