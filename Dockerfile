FROM php:8.2-cli-bookworm

# Install system dependencies required by wkhtmltopdf
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    fontconfig \
    fonts-thai-tlwg \
    git \
    libfontconfig1 \
    libfreetype6 \
    libjpeg62-turbo \
    libpng16-16 \
    libssl3 \
    libx11-6 \
    libxcb1 \
    libxext6 \
    libxrender1 \
    unzip \
    xfonts-75dpi \
    xfonts-base \
    zip \
    && rm -rf /var/lib/apt/lists/*

# Install wkhtmltopdf 0.12.6.1 with patched Qt (required for correct Unicode/Thai rendering)
# Do NOT use `apt-get install wkhtmltopdf` — that package is headless-only and breaks Thai fonts
# Architecture is detected automatically (supports amd64 and arm64)
RUN ARCH=$(dpkg --print-architecture) \
    && curl -fsSL -o /tmp/wkhtmltox.deb \
       "https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6.1-3/wkhtmltox_0.12.6.1-3.bookworm_${ARCH}.deb" \
    && dpkg -i /tmp/wkhtmltox.deb \
    || (apt-get install -f -y && dpkg -i /tmp/wkhtmltox.deb) \
    && rm /tmp/wkhtmltox.deb \
    && wkhtmltopdf --version

# Download Sarabun font files (Thai language font used in templates)
RUN mkdir -p /app/fonts \
    && curl -fsSL -o /app/fonts/Sarabun-Regular.ttf \
       "https://github.com/google/fonts/raw/main/ofl/sarabun/Sarabun-Regular.ttf" \
    && curl -fsSL -o /app/fonts/Sarabun-Bold.ttf \
       "https://github.com/google/fonts/raw/main/ofl/sarabun/Sarabun-Bold.ttf"

# Register fonts with the system font cache so wkhtmltopdf can discover them
RUN mkdir -p /usr/share/fonts/truetype/sarabun \
    && cp /app/fonts/*.ttf /usr/share/fonts/truetype/sarabun/ \
    && fc-cache -f -v

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Install PHP dependencies (separate layer for Docker cache efficiency)
COPY composer.json composer.lock* ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Copy application source
COPY . .

# Ensure storage directory exists and is writable
RUN mkdir -p /app/storage && chmod 777 /app/storage

EXPOSE 8080

# PHP built-in server — routes all requests through public/index.php (Slim handles routing)
CMD ["php", "-S", "0.0.0.0:8080", "-t", "/app/public", "/app/public/index.php"]
