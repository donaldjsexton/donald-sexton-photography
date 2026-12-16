<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BookedJobController as AdminBookedJobController;
use App\Http\Controllers\Admin\BookingProposalController as AdminBookingProposalController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\ContactController as AdminContactController;
use App\Http\Controllers\Admin\ContractController as AdminContractController;
use App\Http\Controllers\Admin\ContractTemplateController as AdminContractTemplateController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DomainController as AdminDomainController;
use App\Http\Controllers\Admin\GalleryAlbumController as AdminGalleryAlbumController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\GalleryShareLinkController as AdminGalleryShareLinkController;
use App\Http\Controllers\Admin\GoogleOAuthController as AdminGoogleOAuthController;
use App\Http\Controllers\Admin\HomepageBlockController as AdminHomepageBlockController;
use App\Http\Controllers\Admin\HomepageSettingsController as AdminHomepageSettingsController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\JournalPostBlockController as AdminJournalPostBlockController;
use App\Http\Controllers\Admin\JournalPostController as AdminJournalPostController;
use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\PageBlockController as AdminPageBlockController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PushSubscriptionController as AdminPushSubscriptionController;
use App\Http\Controllers\Admin\QuestionnaireController as AdminQuestionnaireController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SquareOAuthController as AdminSquareOAuthController;
use App\Http\Controllers\Admin\StoreProductController as AdminStoreProductController;
use App\Http\Controllers\Admin\VenueController as AdminVenueController;
use App\Http\Controllers\Admin\WeddingStoryController as AdminWeddingStoryController;
use App\Http\Controllers\AnalyticsBeaconController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\ContractPublicController;
use App\Http\Controllers\GalleryEmbedController;
use App\Http\Controllers\GalleryShareController;
use App\Http\Controllers\GalleryStoreController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InvoicePublicController;
use App\Http\Controllers\InvoicePublicPaymentController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\JournalFeedController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\ArdController;
use App\Http\Controllers\LlmsTxtController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OpenGraphImageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Portal\AuthController as PortalAuthController;
use App\Http\Controllers\Portal\ContractController as PortalContractController;
use App\Http\Controllers\Portal\DashboardController as PortalDashboardController;
use App\Http\Controllers\Portal\GalleryController as PortalGalleryController;
use App\Http\Controllers\Portal\InvoiceController as PortalInvoiceController;
use App\Http\Controllers\Portal\PasswordResetController as PortalPasswordResetController;
use App\Http\Controllers\Portal\PayPalPaymentController as PortalPayPalPaymentController;
use App\Http\Controllers\Portal\PortalInviteController;
use App\Http\Controllers\Portal\ProposalController as PortalProposalController;
use App\Http\Controllers\Portal\QuestionnaireController as PortalQuestionnaireController;
use App\Http\Controllers\Portal\SettingsController as PortalSettingsController;
use App\Http\Controllers\Portal\SquarePaymentController as PortalSquarePaymentController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\Webhooks\PayPalWebhookController;
use App\Http\Controllers\Webhooks\SquareWebhookController;
use App\Http\Controllers\WeddingStoryController;
use App\Http\Middleware\CachePublicResponses;
use App\Models\Site;
use App\Models\SiteDomain;
use App\Models\SiteSetting;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
 * Bot-facing GET endpoints — social-card images, sitemaps, feeds, robots, and
 * verification files — are fetched by crawlers and link unfurlers that never
 * carry a session cookie. Running them through StartSession spawns a throwaway
 * session record on every hit (which floods the session store under crawler
 * load and slows session reads/writes site-wide) and emits a Set-Cookie that
 * stops the CDN from caching the response. These routes keep ResolveTenant from
 * the web group; they only opt out of the session/cookie/CSRF layer.
 *
 * @var array<int, class-string>
 */
$statelessBotMiddleware = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
];

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');

        Route::get('/homepage', [AdminHomepageSettingsController::class, 'edit'])->name('homepage.edit');
        Route::put('/homepage', [AdminHomepageSettingsController::class, 'update'])->name('homepage.update');

        Route::get('/domains', [AdminDomainController::class, 'index'])->name('domains.index');
        Route::post('/domains', [AdminDomainController::class, 'store'])->name('domains.store');
        Route::post('/domains/{siteDomain}/verify', [AdminDomainController::class, 'verify'])->name('domains.verify');
        Route::delete('/domains/{siteDomain}', [AdminDomainController::class, 'destroy'])->name('domains.destroy');

        Route::post('/homepage/blocks/seed', [AdminHomepageBlockController::class, 'seed'])->name('homepage.blocks.seed');
        Route::post('/homepage/blocks', [AdminHomepageBlockController::class, 'store'])->name('homepage.blocks.store');
        Route::patch('/homepage/blocks/reorder', [AdminHomepageBlockController::class, 'reorder'])->name('homepage.blocks.reorder');
        Route::put('/homepage/blocks/{block}', [AdminHomepageBlockController::class, 'update'])->name('homepage.blocks.update');
        Route::delete('/homepage/blocks/{block}', [AdminHomepageBlockController::class, 'destroy'])->name('homepage.blocks.destroy');
        Route::post('/homepage/blocks/{block}/media', [AdminHomepageBlockController::class, 'attachMedia'])->name('homepage.blocks.media.attach');
        Route::delete('/homepage/blocks/{block}/media/{media}', [AdminHomepageBlockController::class, 'detachMedia'])->name('homepage.blocks.media.detach');
        Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/google/connect', [AdminGoogleOAuthController::class, 'redirect'])->name('settings.google.connect');
        Route::get('/settings/google/callback', [AdminGoogleOAuthController::class, 'callback'])->name('settings.google.callback');
        Route::post('/settings/google/disconnect', [AdminGoogleOAuthController::class, 'disconnect'])->name('settings.google.disconnect');
        Route::get('/settings/square/connect', [AdminSquareOAuthController::class, 'redirect'])->name('settings.square.connect');
        Route::get('/settings/square/callback', [AdminSquareOAuthController::class, 'callback'])->name('settings.square.callback');
        Route::post('/settings/square/disconnect', [AdminSquareOAuthController::class, 'disconnect'])->name('settings.square.disconnect');
        Route::post('/settings/google/business-profile', [AdminSettingsController::class, 'updateBusinessProfile'])->name('settings.gbp.update');
        Route::get('/inquiries', [AdminInquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/create', [AdminInquiryController::class, 'create'])->name('inquiries.create');
        Route::post('/inquiries', [AdminInquiryController::class, 'store'])->name('inquiries.store');
        Route::post('/inquiries/{inquiry}/questionnaire', [AdminInquiryController::class, 'generateQuestionnaire'])->name('inquiries.questionnaire.generate');
        Route::get('/inquiries/{inquiry}/questionnaire', [AdminInquiryController::class, 'showQuestionnaire'])->name('inquiries.questionnaire.show');
        Route::get('/inquiries/{inquiry}/edit', [AdminInquiryController::class, 'edit'])->name('inquiries.edit');
        Route::put('/inquiries/{inquiry}', [AdminInquiryController::class, 'update'])->name('inquiries.update');
        Route::post('/inquiries/{inquiry}/draft-reply', [AdminInquiryController::class, 'draftReply'])->name('inquiries.draft-reply');
        Route::post('/inquiries/{inquiry}/reply', [AdminInquiryController::class, 'reply'])->name('inquiries.reply');
        Route::delete('/inquiries/{inquiry}', [AdminInquiryController::class, 'destroy'])->name('inquiries.destroy');

        Route::get('/booked-jobs', [AdminBookedJobController::class, 'index'])->name('booked-jobs.index');
        Route::get('/booked-jobs/{bookedJob}', [AdminBookedJobController::class, 'show'])->name('booked-jobs.show');
        Route::put('/booked-jobs/{bookedJob}', [AdminBookedJobController::class, 'update'])->name('booked-jobs.update');
        Route::put('/booked-jobs/{bookedJob}/reschedule', [AdminBookedJobController::class, 'reschedule'])->name('booked-jobs.reschedule');

        Route::get('/contacts', [AdminContactController::class, 'index'])->name('contacts.index');
        Route::get('/contacts/{contact}', [AdminContactController::class, 'show'])->name('contacts.show');
        Route::post('/contacts/{contact}/suppress', [AdminContactController::class, 'suppress'])->name('contacts.suppress');
        Route::post('/contacts/{contact}/unsuppress', [AdminContactController::class, 'unsuppress'])->name('contacts.unsuppress');

        Route::get('/clients', [AdminClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/create', [AdminClientController::class, 'create'])->name('clients.create');
        Route::post('/clients', [AdminClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{client}', [AdminClientController::class, 'show'])->name('clients.show');
        Route::get('/questionnaires/{questionnaire}', [AdminQuestionnaireController::class, 'show'])->name('questionnaires.show');
        Route::get('/clients/{client}/edit', [AdminClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{client}', [AdminClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{client}', [AdminClientController::class, 'destroy'])->name('clients.destroy');
        Route::post('/clients/{client}/portal-invite', [AdminClientController::class, 'sendPortalInvite'])->name('clients.portal-invite');
        Route::post('/clients/{client}/questionnaire', [AdminClientController::class, 'sendQuestionnaire'])->name('clients.questionnaire');
        Route::post('/inquiries/{inquiry}/convert-to-client', [AdminClientController::class, 'convertFromInquiry'])->name('clients.convert-from-inquiry');

        Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [AdminInvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [AdminInvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [AdminInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/edit', [AdminInvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('/invoices/{invoice}', [AdminInvoiceController::class, 'update'])->name('invoices.update');
        Route::delete('/invoices/{invoice}', [AdminInvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::post('/invoices/{invoice}/send', [AdminInvoiceController::class, 'send'])->name('invoices.send');
        Route::post('/invoices/{invoice}/void', [AdminInvoiceController::class, 'void'])->name('invoices.void');
        Route::get('/invoices/{invoice}/pdf', [AdminInvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
        Route::post('/invoices/{invoice}/payments', [AdminInvoiceController::class, 'recordPayment'])->name('invoices.payments.store');
        Route::post('/invoices/{invoice}/payments/{payment}/refund', [AdminInvoiceController::class, 'recordRefund'])->name('invoices.payments.refund');

        Route::get('/contract-templates', [AdminContractTemplateController::class, 'index'])->name('contract-templates.index');
        Route::get('/contract-templates/create', [AdminContractTemplateController::class, 'create'])->name('contract-templates.create');
        Route::post('/contract-templates', [AdminContractTemplateController::class, 'store'])->name('contract-templates.store');
        Route::get('/contract-templates/{contractTemplate}/edit', [AdminContractTemplateController::class, 'edit'])->name('contract-templates.edit');
        Route::put('/contract-templates/{contractTemplate}', [AdminContractTemplateController::class, 'update'])->name('contract-templates.update');
        Route::delete('/contract-templates/{contractTemplate}', [AdminContractTemplateController::class, 'destroy'])->name('contract-templates.destroy');

        Route::get('/proposals/create', [AdminBookingProposalController::class, 'create'])->name('proposals.create');
        Route::post('/proposals', [AdminBookingProposalController::class, 'store'])->name('proposals.store');

        Route::get('/contracts', [AdminContractController::class, 'index'])->name('contracts.index');
        Route::get('/contracts/create', [AdminContractController::class, 'create'])->name('contracts.create');
        Route::post('/contracts', [AdminContractController::class, 'store'])->name('contracts.store');
        Route::post('/contracts/preview', [AdminContractController::class, 'preview'])->name('contracts.preview');
        Route::get('/contracts/{contract}', [AdminContractController::class, 'show'])->name('contracts.show');
        Route::get('/contracts/{contract}/edit', [AdminContractController::class, 'edit'])->name('contracts.edit');
        Route::put('/contracts/{contract}', [AdminContractController::class, 'update'])->name('contracts.update');
        Route::delete('/contracts/{contract}', [AdminContractController::class, 'destroy'])->name('contracts.destroy');
        Route::post('/contracts/{contract}/send', [AdminContractController::class, 'send'])->name('contracts.send');
        Route::post('/contracts/{contract}/send-proposal', [AdminContractController::class, 'sendProposal'])->name('contracts.send-proposal');
        Route::post('/contracts/{contract}/void', [AdminContractController::class, 'void'])->name('contracts.void');
        Route::get('/contracts/{contract}/pdf', [AdminContractController::class, 'downloadPdf'])->name('contracts.pdf');

        Route::post('/push/subscribe', [AdminPushSubscriptionController::class, 'store'])->name('push.subscribe');
        Route::post('/push/unsubscribe', [AdminPushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

        Route::get('/media', [AdminMediaController::class, 'index'])->name('media.index');
        Route::get('/media/picker', [AdminMediaController::class, 'picker'])->name('media.picker');
        Route::get('/media/create', [AdminMediaController::class, 'create'])->name('media.create');
        Route::post('/media', [AdminMediaController::class, 'store'])->name('media.store');
        Route::post('/media/upload', [AdminMediaController::class, 'upload'])->name('media.upload');
        Route::get('/media/{media}/edit', [AdminMediaController::class, 'edit'])->name('media.edit');
        Route::put('/media/{media}', [AdminMediaController::class, 'update'])->name('media.update');

        Route::get('/pages', [AdminPageController::class, 'index'])->name('pages.index');
        Route::get('/pages/create', [AdminPageController::class, 'create'])->name('pages.create');
        Route::post('/pages', [AdminPageController::class, 'store'])->name('pages.store');
        Route::post('/pages/generate-location', [AdminPageController::class, 'generateLocation'])->name('pages.generate-location');
        Route::get('/pages/{page}/edit', [AdminPageController::class, 'edit'])->name('pages.edit');
        Route::put('/pages/{page}', [AdminPageController::class, 'update'])->name('pages.update');
        Route::post('/pages/{page}/blocks', [AdminPageBlockController::class, 'store'])->name('pages.blocks.store');
        Route::patch('/pages/{page}/blocks/reorder', [AdminPageBlockController::class, 'reorder'])->name('pages.blocks.reorder');
        Route::put('/pages/{page}/blocks/{block}', [AdminPageBlockController::class, 'update'])->name('pages.blocks.update');
        Route::delete('/pages/{page}/blocks/{block}', [AdminPageBlockController::class, 'destroy'])->name('pages.blocks.destroy');
        Route::post('/pages/{page}/blocks/{block}/media', [AdminPageBlockController::class, 'attachMedia'])->name('pages.blocks.media.attach');
        Route::delete('/pages/{page}/blocks/{block}/media/{media}', [AdminPageBlockController::class, 'detachMedia'])->name('pages.blocks.media.detach');

        Route::get('/wedding-stories', [AdminWeddingStoryController::class, 'index'])->name('wedding-stories.index');
        Route::get('/wedding-stories/create', [AdminWeddingStoryController::class, 'create'])->name('wedding-stories.create');
        Route::post('/wedding-stories', [AdminWeddingStoryController::class, 'store'])->name('wedding-stories.store');
        Route::get('/wedding-stories/{weddingStory}/edit', [AdminWeddingStoryController::class, 'edit'])->name('wedding-stories.edit');
        Route::put('/wedding-stories/{weddingStory}', [AdminWeddingStoryController::class, 'update'])->name('wedding-stories.update');
        Route::post('/wedding-stories/{weddingStory}/media', [AdminWeddingStoryController::class, 'attachMedia'])->name('wedding-stories.media.attach');
        Route::patch('/wedding-stories/{weddingStory}/media/reorder', [AdminWeddingStoryController::class, 'reorderMedia'])->name('wedding-stories.media.reorder');
        Route::delete('/wedding-stories/{weddingStory}/media/{media}', [AdminWeddingStoryController::class, 'detachMedia'])->name('wedding-stories.media.detach');
        Route::post('/wedding-stories/{weddingStory}/media/{media}/hero', [AdminWeddingStoryController::class, 'setHero'])->name('wedding-stories.media.hero');

        Route::get('/journal-posts', [AdminJournalPostController::class, 'index'])->name('journal-posts.index');
        Route::get('/journal-posts/create', [AdminJournalPostController::class, 'create'])->name('journal-posts.create');
        Route::post('/journal-posts', [AdminJournalPostController::class, 'store'])->name('journal-posts.store');
        Route::get('/journal-posts/{journalPost}/edit', [AdminJournalPostController::class, 'edit'])->name('journal-posts.edit');
        Route::put('/journal-posts/{journalPost}', [AdminJournalPostController::class, 'update'])->name('journal-posts.update');
        Route::post('/journal-posts/{journalPost}/media', [AdminJournalPostController::class, 'attachMedia'])->name('journal-posts.media.attach');
        Route::patch('/journal-posts/{journalPost}/media/reorder', [AdminJournalPostController::class, 'reorderMedia'])->name('journal-posts.media.reorder');
        Route::delete('/journal-posts/{journalPost}/media/{media}', [AdminJournalPostController::class, 'detachMedia'])->name('journal-posts.media.detach');
        Route::post('/journal-posts/{journalPost}/media/{media}/hero', [AdminJournalPostController::class, 'setHero'])->name('journal-posts.media.hero');

        Route::post('/journal-posts/{journalPost}/blocks', [AdminJournalPostBlockController::class, 'store'])->name('journal-posts.blocks.store');
        Route::patch('/journal-posts/{journalPost}/blocks/reorder', [AdminJournalPostBlockController::class, 'reorder'])->name('journal-posts.blocks.reorder');
        Route::put('/journal-posts/{journalPost}/blocks/{block}', [AdminJournalPostBlockController::class, 'update'])->name('journal-posts.blocks.update');
        Route::delete('/journal-posts/{journalPost}/blocks/{block}', [AdminJournalPostBlockController::class, 'destroy'])->name('journal-posts.blocks.destroy');
        Route::post('/journal-posts/{journalPost}/blocks/{block}/media', [AdminJournalPostBlockController::class, 'attachMedia'])->name('journal-posts.blocks.media.attach');
        Route::delete('/journal-posts/{journalPost}/blocks/{block}/media/{media}', [AdminJournalPostBlockController::class, 'detachMedia'])->name('journal-posts.blocks.media.detach');

        Route::get('/venues', [AdminVenueController::class, 'index'])->name('venues.index');
        Route::get('/venues/create', [AdminVenueController::class, 'create'])->name('venues.create');
        Route::post('/venues', [AdminVenueController::class, 'store'])->name('venues.store');
        Route::get('/venues/{venue}/edit', [AdminVenueController::class, 'edit'])->name('venues.edit');
        Route::put('/venues/{venue}', [AdminVenueController::class, 'update'])->name('venues.update');
        Route::delete('/venues/{venue}', [AdminVenueController::class, 'destroy'])->name('venues.destroy');

        Route::get('/galleries', [AdminGalleryController::class, 'index'])->name('galleries.index');
        Route::get('/galleries/create', [AdminGalleryController::class, 'create'])->name('galleries.create');
        Route::post('/galleries', [AdminGalleryController::class, 'store'])->name('galleries.store');
        Route::get('/galleries/{gallery}/edit', [AdminGalleryController::class, 'edit'])->name('galleries.edit');
        Route::put('/galleries/{gallery}', [AdminGalleryController::class, 'update'])->name('galleries.update');
        Route::delete('/galleries/{gallery}', [AdminGalleryController::class, 'destroy'])->name('galleries.destroy');
        Route::post('/galleries/{gallery}/cover/{photo}', [AdminGalleryController::class, 'setCover'])->name('galleries.cover');
        Route::get('/galleries/{gallery}/photos/{photo}/thumb', [AdminGalleryController::class, 'thumbnail'])->name('galleries.photos.thumb');

        Route::post('/galleries/{gallery}/albums', [AdminGalleryAlbumController::class, 'store'])->name('galleries.albums.store');
        Route::put('/galleries/{gallery}/albums/{album}', [AdminGalleryAlbumController::class, 'update'])->name('galleries.albums.update');
        Route::delete('/galleries/{gallery}/albums/{album}', [AdminGalleryAlbumController::class, 'destroy'])->name('galleries.albums.destroy');
        Route::post('/galleries/{gallery}/albums/{album}/photos', [AdminGalleryAlbumController::class, 'storePhotos'])->name('galleries.albums.photos.store');
        Route::post('/galleries/{gallery}/albums/{album}/photos/upload', [AdminGalleryAlbumController::class, 'uploadPhotos'])->name('galleries.albums.photos.upload');
        Route::post('/galleries/{gallery}/albums/{album}/photos/stream', [AdminGalleryAlbumController::class, 'streamUpload'])->name('galleries.albums.photos.stream');
        Route::delete('/galleries/{gallery}/albums/{album}/photos/{photo}', [AdminGalleryAlbumController::class, 'destroyPhoto'])->name('galleries.albums.photos.destroy');

        Route::get('/store/products', [AdminStoreProductController::class, 'index'])->name('store.products.index');
        Route::put('/store/products/{product}', [AdminStoreProductController::class, 'update'])->name('store.products.update');

        Route::post('/galleries/{gallery}/shares', [AdminGalleryShareLinkController::class, 'store'])->name('galleries.shares.store');
        Route::delete('/galleries/{gallery}/shares/{shareToken}', [AdminGalleryShareLinkController::class, 'destroy'])->name('galleries.shares.destroy');

        Route::get('/logs', [AdminLogController::class, 'index'])->name('logs.index');

    });
});

Route::get('/', HomeController::class)->name('home')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);

Route::post('/a/t', AnalyticsBeaconController::class)
    ->name('analytics.beacon')
    ->withoutMiddleware($statelessBotMiddleware)
    ->middleware('throttle:120,1');

Route::get('/start', [OnboardingController::class, 'create'])->name('onboarding.create');
Route::post('/start', [OnboardingController::class, 'store'])->name('onboarding.store');

Route::get('/about', [PageController::class, 'about'])->name('pages.about')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);

Route::get('/weddings', [WeddingStoryController::class, 'index'])->name('weddings.index')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/weddings/{slug}', [WeddingStoryController::class, 'show'])->name('weddings.show')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);

Route::get('/journal', [JournalController::class, 'index'])->name('journal.index')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/journal/feed.atom', JournalFeedController::class)->name('journal.feed')->withoutMiddleware($statelessBotMiddleware);
Route::get('/journal/category/{slug}', [JournalController::class, 'category'])->name('journal.category')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/journal/tag/{slug}', [JournalController::class, 'tag'])->name('journal.tag')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/journal/{slug}', [JournalController::class, 'show'])->name('journal.show')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);

Route::get('/venues/search', [VenueController::class, 'search'])->name('venues.search');
Route::get('/venues', [VenueController::class, 'index'])->name('venues.index')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/venues/{slug}', [VenueController::class, 'show'])->name('venues.show')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/locations/{slug}', [PageController::class, 'location'])->name('pages.location')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);

Route::withoutMiddleware($statelessBotMiddleware)->group(function () {
    Route::get('/og/wedding-stories/{slug}.png', [OpenGraphImageController::class, 'story'])->name('og.story');
    Route::get('/og/journal/{slug}.png', [OpenGraphImageController::class, 'journalPost'])->name('og.journal');
    Route::get('/og/venues/{slug}.png', [OpenGraphImageController::class, 'venue'])->name('og.venue');
});

Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('legal.privacy')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/terms-of-service', [PageController::class, 'terms'])->name('legal.terms')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/accessibility', [PageController::class, 'accessibility'])->name('legal.accessibility')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
Route::get('/data-deletion', [PageController::class, 'dataDeletion'])->name('legal.data-deletion')->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);

Route::get('/api/availability', AvailabilityController::class)
    ->name('availability.show')
    ->withoutMiddleware($statelessBotMiddleware)
    ->middleware('throttle:60,1');

Route::get('/quiz', [QuizController::class, 'show'])->name('quiz.show');
Route::post('/quiz', [QuizController::class, 'store'])->middleware('throttle:10,1')->name('quiz.store');
Route::get('/quiz/unsubscribe/{token}', [QuizController::class, 'unsubscribe'])->name('quiz.unsubscribe');
Route::get('/inquire', [InquiryController::class, 'create'])->name('inquiry.create');
Route::post('/inquire', [InquiryController::class, 'store'])->middleware('throttle:inquiry')->name('inquiry.store');
Route::get('/thank-you', [InquiryController::class, 'thankYou'])->name('inquiry.thank-you');

Route::get('/questionnaire/thank-you', [QuestionnaireController::class, 'thankYou'])->name('questionnaire.thank-you');
Route::get('/questionnaire/{questionnaire}', [QuestionnaireController::class, 'show'])->name('questionnaire.show');
Route::put('/questionnaire/{questionnaire}', [QuestionnaireController::class, 'update'])->name('questionnaire.update');

Route::get('/galleries/{gallery:uuid}/embed/{photo}', [GalleryEmbedController::class, 'photo'])->name('galleries.embed.photo');

Route::prefix('g')->name('galleries.share.')->group(function () {
    Route::get('/{token}', [GalleryShareController::class, 'show'])->name('show');
    Route::post('/{token}/unlock', [GalleryShareController::class, 'unlock'])->name('unlock');
    Route::get('/{token}/download', [GalleryShareController::class, 'downloadAll'])->name('download');
    Route::get('/{token}/p/{photo}', [GalleryShareController::class, 'photo'])->name('photo');
    Route::get('/{token}/p/{photo}/download', [GalleryShareController::class, 'downloadPhoto'])->name('photo.download');

    Route::get('/{token}/store/cart', [GalleryStoreController::class, 'cart'])->name('store.cart');
    Route::get('/{token}/store/p/{photo}/products', [GalleryStoreController::class, 'products'])->name('store.products');
    Route::post('/{token}/store/cart/items', [GalleryStoreController::class, 'addItem'])->name('store.cart.add');
    Route::patch('/{token}/store/cart/items/{item}', [GalleryStoreController::class, 'updateItem'])->name('store.cart.update');
    Route::delete('/{token}/store/cart/items/{item}', [GalleryStoreController::class, 'removeItem'])->name('store.cart.remove');
});

Route::middleware('signed')->group(function () {
    Route::get('/invoices/{invoice}', [InvoicePublicController::class, 'show'])->name('invoices.public.show');
    Route::get('/invoices/{invoice}/pdf', [InvoicePublicController::class, 'downloadPdf'])->name('invoices.public.pdf');
    Route::post('/invoices/{invoice}/pay', [InvoicePublicPaymentController::class, 'store'])->middleware('throttle:12,1')->name('invoices.public.pay');
    Route::get('/contracts/{contract}', [ContractPublicController::class, 'show'])->name('contracts.public.show');
    Route::get('/contracts/{contract}/pdf', [ContractPublicController::class, 'downloadPdf'])->name('contracts.public.pdf');
    Route::post('/contracts/{contract}/code', [ContractPublicController::class, 'sendCode'])->middleware('throttle:6,1')->name('contracts.public.code');
    Route::post('/contracts/{contract}/sign', [ContractPublicController::class, 'sign'])->middleware('throttle:12,1')->name('contracts.public.sign');
});

Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('signed')->group(function () {
        Route::get('/invite/{client:uuid}/setup', [PortalInviteController::class, 'show'])->name('invite.show');
        Route::post('/invite/{client:uuid}/setup', [PortalInviteController::class, 'store'])->name('invite.store');
    });

    Route::middleware('guest:client,venue')->group(function () {
        Route::get('/login', [PortalAuthController::class, 'create'])->name('login');
        Route::post('/login', [PortalAuthController::class, 'store'])->name('login.store');
        Route::post('/login/code', [PortalAuthController::class, 'sendCode'])->middleware('throttle:10,1')->name('login.code');
        Route::get('/login/code', [PortalAuthController::class, 'showCode'])->name('login.code.show');
        Route::post('/login/code/verify', [PortalAuthController::class, 'verifyCode'])->middleware('throttle:10,1')->name('login.code.verify');
        Route::get('/forgot-password', [PortalPasswordResetController::class, 'request'])->name('password.request');
        Route::post('/forgot-password', [PortalPasswordResetController::class, 'email'])->name('password.email');
        Route::get('/reset-password/{token}', [PortalPasswordResetController::class, 'reset'])->name('password.reset');
        Route::post('/reset-password', [PortalPasswordResetController::class, 'update'])->name('password.update');
    });

    Route::middleware('auth:client,venue')->group(function () {
        Route::post('/logout', [PortalAuthController::class, 'destroy'])->name('logout');
        Route::get('/', PortalDashboardController::class)->name('dashboard');
        Route::get('/invoices', [PortalInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [PortalInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/pdf', [PortalInvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
        Route::post('/invoices/{invoice}/pay/square', [PortalSquarePaymentController::class, 'store'])->name('invoices.pay.square');
        Route::post('/invoices/{invoice}/pay/paypal/orders', [PortalPayPalPaymentController::class, 'createOrder'])->name('invoices.pay.paypal.create');
        Route::post('/invoices/{invoice}/pay/paypal/capture', [PortalPayPalPaymentController::class, 'capture'])->name('invoices.pay.paypal.capture');

        Route::get('/proposals/{contract}', [PortalProposalController::class, 'show'])->name('proposals.show');

        Route::get('/contracts', [PortalContractController::class, 'index'])->name('contracts.index');
        Route::get('/contracts/{contract}', [PortalContractController::class, 'show'])->name('contracts.show');
        Route::get('/contracts/{contract}/pdf', [PortalContractController::class, 'downloadPdf'])->name('contracts.pdf');
        Route::post('/contracts/{contract}/sign', [PortalContractController::class, 'sign'])->name('contracts.sign');
        Route::post('/contracts/{contract}/decline', [PortalContractController::class, 'decline'])->name('contracts.decline');

        Route::middleware('auth:client')->group(function () {
            Route::get('/settings', [PortalSettingsController::class, 'edit'])->name('settings.edit');
            Route::patch('/settings', [PortalSettingsController::class, 'update'])->name('settings.update');

            Route::get('/questionnaires', [PortalQuestionnaireController::class, 'index'])->name('questionnaires.index');
            Route::get('/questionnaires/{questionnaire}', [PortalQuestionnaireController::class, 'show'])->name('questionnaires.show');
            Route::put('/questionnaires/{questionnaire}', [PortalQuestionnaireController::class, 'update'])->name('questionnaires.update');

            Route::get('/galleries', [PortalGalleryController::class, 'index'])->name('galleries.index');
            Route::get('/galleries/{gallery}', [PortalGalleryController::class, 'show'])->name('galleries.show');
            Route::get('/galleries/{gallery}/download', [PortalGalleryController::class, 'downloadAll'])->name('galleries.download');
            Route::get('/galleries/{gallery}/p/{photo}', [PortalGalleryController::class, 'photo'])->name('galleries.photo');
            Route::get('/galleries/{gallery}/p/{photo}/download', [PortalGalleryController::class, 'downloadPhoto'])->name('galleries.photo.download');
        });
    });
});

Route::post('/webhooks/square', SquareWebhookController::class)
    ->name('webhooks.square')
    ->withoutMiddleware([PreventRequestForgery::class]);

Route::post('/webhooks/paypal', PayPalWebhookController::class)
    ->name('webhooks.paypal')
    ->withoutMiddleware([PreventRequestForgery::class]);

Route::get('/tenancy/tls-check', function (Request $request) {
    $domain = strtolower(trim((string) $request->query('domain')));
    $appDomain = strtolower((string) config('app.domain'));

    abort_if($domain === '', 400);

    $known = $domain === $appDomain
        || (str_ends_with($domain, '.'.$appDomain) && Site::query()->active()
            ->where('subdomain', trim(substr($domain, 0, -(strlen($appDomain) + 1)), '.'))
            ->exists())
        || Site::query()->active()->where('primary_domain', $domain)->exists()
        || SiteDomain::query()->verified()->where('host', $domain)->exists();

    abort_unless($known, 404);

    return response('', 200);
})->name('tenancy.tls-check');

Route::withoutMiddleware($statelessBotMiddleware)->group(function () {
    Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
    Route::get('/llms.txt', LlmsTxtController::class)->name('llms');
    Route::get('/.well-known/ard.json', ArdController::class)->name('ard');
});

Route::get('/{key}.txt', function (string $key) {
    $expected = trim((string) (SiteSetting::current()->indexnow_key ?? ''));

    abort_if($expected === '' || ! hash_equals($expected, $key), 404);

    return response($expected."\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->where('key', '[a-f0-9]{8,128}')->name('indexnow.key')->withoutMiddleware($statelessBotMiddleware);

Route::get('/robots.txt', function () {
    $aiCrawlers = [
        'GPTBot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'ClaudeBot',
        'Claude-Web',
        'anthropic-ai',
        'PerplexityBot',
        'Perplexity-User',
        'Google-Extended',
        'Applebot-Extended',
        'Bytespider',
        'meta-externalagent',
        'Amazonbot',
        'CCBot',
    ];

    $lines = [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /admin/',
    ];

    foreach ($aiCrawlers as $agent) {
        $lines[] = '';
        $lines[] = 'User-agent: '.$agent;
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: /admin';
        $lines[] = 'Disallow: /admin/';
    }

    $lines[] = '';
    $lines[] = 'Sitemap: '.route('sitemap');

    return response(implode("\n", $lines)."\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('robots')->withoutMiddleware($statelessBotMiddleware);

Route::fallback(LegacyRedirectController::class)->withoutMiddleware($statelessBotMiddleware)->middleware(CachePublicResponses::class);
