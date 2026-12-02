# Image Dolibarr CATIE (Gaaspard).
#
# Dérivée de l'image upshift/dolibarr (https://github.com/upshift-docker/dolibarr) :
# mêmes paquets, même configuration PHP et Apache, même entrypoint (configuration par
# variables d'environnement, installation, migrations). Deux différences :
#   - le code vient de CE dépôt (tag Dolibarr + commits « catie: »), pas de l'archive
#     officielle, et il est posé directement dans /var/www/html : pas de volume pour le
#     code, une nouvelle image remplace tout le code au redémarrage ;
#   - modules tiers (sirene, advancedictionaries) livrés dans custom/.
#
# Construire depuis la racine du dépôt (voir docker/catie/README.md, build.sh) :
#   docker/catie/build.sh            → ghcr.io/catie-aq/dolibarr:<version>-catie
#
# PHP : paquets php84 d'Alpine, à jour au moment de la construction. Reconstruire
# l'image (sans cache : --pull --no-cache) suffit à prendre les correctifs de sécurité ;
# la CI le fait chaque semaine (.github/workflows/catie-image.yml).

ARG ALPINE_VERSION=3.24
FROM alpine:${ALPINE_VERSION}

LABEL org.opencontainers.image.source="https://github.com/catie-aq/dolibarr"
LABEL org.opencontainers.image.description="Dolibarr CATIE (Gaaspard), dérivé d'upshift/dolibarr"

RUN set -eux; \
	apk add --no-cache \
		bash \
		openssl \
		rsync \
		apache2 \
		php84 \
		php84-apache2 \
		php84-bz2 \
		php84-calendar \
		php84-ctype \
		php84-curl \
		php84-fileinfo \
		php84-gd \
		php84-imap \
		php84-intl \
		php84-json \
		php84-ldap \
		php84-mbstring \
		php84-mysqli \
		php84-opcache \
		php84-openssl \
		php84-pdo \
		php84-pdo_mysql \
		php84-pdo_pgsql \
		php84-pdo_sqlite \
		php84-pecl-imagick \
		php84-pecl-zstd \
		php84-pgsql \
		php84-session \
		php84-simplexml \
		php84-soap \
		php84-tokenizer \
		php84-xml \
		php84-xmlreader \
		php84-xmlwriter \
		php84-zip \
		mariadb-client \
		postgresql-client \
		tar \
		gzip \
		bzip2 \
		zstd \
		zip \
		tzdata \
	; \
	sed -i \
		-e 's%^;*allow_url_fopen\s*=.*%allow_url_fopen = Off%' \
		-e 's%^;*disable_functions\s*=.*%disable_functions = pcntl_alarm,pcntl_fork,pcntl_waitpid,pcntl_wait,pcntl_wifexited,pcntl_wifstopped,pcntl_wifsignaled,pcntl_wifcontinued,pcntl_wexitstatus,pcntl_wtermsig,pcntl_wstopsig,pcntl_signal,pcntl_signal_get_handler,pcntl_signal_dispatch,pcntl_get_last_error,pcntl_strerror,pcntl_sigprocmask,pcntl_sigwaitinfo,pcntl_sigtimedwait,pcntl_exec,pcntl_getpriority,pcntl_setpriority,pcntl_async_signals,passthru,shell_exec,system,proc_open,popen%' \
		-e 's%^;*max_execution_time\s*=.*%max_execution_time = 60%' \
		-e 's%^;*memory_limit\s*=.*%memory_limit = 256M%' \
		-e 's%^;*open_basedir\s*=.*%open_basedir = /var/www/localhost/htdocs:/var/www/documents:/var/www/run:/tmp%' \
		-e 's%^;*post_max_size\s*=.*%post_max_size = 50M%' \
		-e 's%^;*session\.cookie_samesite\s*=.*%session.cookie_samesite = Lax%' \
		-e 's%^;*session\.save_path\s*=.*%session.save_path = /var/www/run%' \
		-e 's%^;*session\.use_strict_mode\s*=.*%session.use_strict_mode = 1%' \
		-e 's%^;*upload_max_filesize\s*=.*%upload_max_filesize = 50M%' \
		/etc/php84/php.ini \
	; \
	sed -i \
		-e 's%^#*LoadModule deflate_module %LoadModule deflate_module %' \
		-e 's%^LoadModule autoindex_module %#LoadModule autoindex_module %' \
		/etc/apache2/httpd.conf \
	; \
	echo \
		'AddOutputFilterByType DEFLATE text/html text/plain text/json text/xml text/css text/javascript application/javascript' \
		> /etc/apache2/conf.d/deflate.conf \
	; \
	install -d -o apache -g root -m 0750 /var/www/html; \
	rm -rf /var/www/localhost/htdocs; \
	ln -s /var/www/html /var/www/localhost/htdocs

# Version Dolibarr du code (lue par build.sh avec docker/catie/dol-version) :
# l'entrypoint s'en sert pour décider des migrations. CATIE_BUILD : date et commit de
# la construction, affichés dans /var/www/html/catie.version.
ARG DOLI_VERSION
ARG CATIE_BUILD=local
ENV DOLI_VERSION=${DOLI_VERSION}
ENV CATIE_BUILD=${CATIE_BUILD}

ENV DOLI_DB_TYPE=mysqli
ENV DOLI_DB_HOST=db
ENV DOLI_DB_PORT=3306
ENV DOLI_DB_USER=dolibarr
ENV DOLI_DB_PASSWORD=dolibarr
ENV DOLI_DB_NAME=dolibarr
ENV DOLI_DB_PREFIX=llx_
ENV DOLI_DB_CHARACTER_SET=utf8
ENV DOLI_DB_COLLATION=utf8_unicode_ci

ENV DOLI_DB_ROOT_LOGIN=''
ENV DOLI_DB_ROOT_PASSWORD=''

ENV DOLI_ADMIN_LOGIN=admin
ENV DOLI_ADMIN_PASSWORD=dolibarr
ENV DOLI_MODULES=''
# CATIE : modules activés au démarrage s'ils ne le sont pas (ex. "modGaaspard")
ENV DOLI_ACTIVATE_MODULES=''

ENV DOLI_URL_ROOT='http://localhost'

ENV DOLI_AUTH=dolibarr

ENV DOLI_LDAP_HOST=127.0.0.1
ENV DOLI_LDAP_PORT=389
ENV DOLI_LDAP_VERSION=3
ENV DOLI_LDAP_SERVERTYPE=openldap
ENV DOLI_LDAP_LOGIN_ATTRIBUTE=uid
ENV DOLI_LDAP_DN=''
ENV DOLI_LDAP_FILTER=''
ENV DOLI_LDAP_ADMIN_LOGIN=''
ENV DOLI_LDAP_ADMIN_PASS=''
ENV DOLI_LDAP_DEBUG=false

ENV DOLI_HTTPS=0
ENV DOLI_PROD=0
ENV DOLI_NO_CSRF_CHECK=0

ENV LANG=fr_FR

# Pas de VOLUME /var/www/html : le code fait partie de l'image.
VOLUME /var/www/documents

# Code en lecture seule pour Apache (comme le rsync --chmod a-w d'upshift) ; custom/
# reste inscriptible, pour les modules montés ou installés.
COPY --chown=apache:root htdocs/ /var/www/html/
COPY --chown=apache:root docker/catie/modules/ /var/www/html/custom/
COPY scripts/ /usr/src/dolibarr/scripts/
COPY --chmod=755 docker/catie/dol-version /usr/local/bin/dol-version
RUN set -eux; \
	chmod -R a-w /var/www/html; \
	chmod 775 /var/www/html/custom; \
	chmod +x /usr/src/dolibarr/scripts/*; \
	test -n "${DOLI_VERSION}"; \
	test "$(dol-version /var/www/html)" = "${DOLI_VERSION}"; \
	echo "${DOLI_VERSION}-catie ${CATIE_BUILD}" > /var/www/html/catie.version

WORKDIR /var/www/html

EXPOSE 80/tcp

# Activation des modules de DOLI_ACTIVATE_MODULES au démarrage (docker-entrypoint). Sous
# /var/www/html pour rester dans l'open_basedir de PHP.
COPY --chown=apache:root --chmod=444 docker/catie/activate-modules.php /var/www/html/catie-activate-modules.php

COPY docker/catie/docker-entrypoint /usr/local/bin/
ENTRYPOINT ["docker-entrypoint"]

COPY docker/catie/apache2-foreground /usr/local/bin/
CMD ["apache2-foreground"]
