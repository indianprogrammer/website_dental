<?php
declare(strict_types=1);

final class SeoController
{
    public static function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        echo robots_txt();
    }

    public static function sitemap(): void
    {
        if (!site_flag('sitemap_enabled')) {
            http_response_code(404);
            echo View::render('public/404.php', ['pageTitle' => 'Sitemap not found']);
            return;
        }
        header('Content-Type: application/xml; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        echo sitemap_xml();
    }

    public static function legacySitemap(): void
    {
        redirect('/sitemap.xml');
    }
}
