# TechCertify — Online Technical Certification Registration Portal
# PHP 8.2 + Apache container configured for Google Cloud Run (PORT 8080)

FROM php:8.2-apache

ENV PORT=8080 \
    APACHE_DOCUMENT_ROOT=/var/www/html

# Enable required Apache modules for .htaccess security rules & headers
RUN a2enmod rewrite headers

# Configure Apache to listen on port 8080 and honor .htaccess rules
RUN sed -ri "s/Listen 80/Listen \${PORT}/g" /etc/apache2/ports.conf \
    && sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:\${PORT}>/g" /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
      '<Directory /var/www/html>' \
      '    Options -Indexes +FollowSymLinks' \
      '    AllowOverride All' \
      '    Require all granted' \
      '    DirectoryIndex index.html index.php' \
      '</Directory>' \
      'ServerTokens Prod' \
      'ServerSignature Off' \
      > /etc/apache2/conf-available/techcertify.conf \
    && a2enconf techcertify

# Configure PHP upload limits, timezone, and basic production hardening
RUN printf '%s\n' \
      'file_uploads = On' \
      'upload_max_filesize = 8M' \
      'post_max_size = 12M' \
      'memory_limit = 128M' \
      'max_execution_time = 30' \
      'display_errors = Off' \
      'log_errors = On' \
      'expose_php = Off' \
      'session.cookie_httponly = 1' \
      'session.use_strict_mode = 1' \
      'date.timezone = Asia/Kolkata' \
      > /usr/local/etc/php/conf.d/techcertify.ini

# Copy portal source files into Apache web root
COPY --chown=www-data:www-data . /var/www/html/

# Ensure runtime data and uploads directories exist and are writable by Apache
RUN mkdir -p /var/www/html/data /var/www/html/uploads \
    && ([ -f /var/www/html/data/registrations.json ] || echo "[]" > /var/www/html/data/registrations.json) \
    && chown -R www-data:www-data /var/www/html/data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/data /var/www/html/uploads

EXPOSE 8080

CMD ["apache2-foreground"]
