FROM httpd:2.4-alpine
RUN apk add --no-cache curl
COPY docker/apache/httpd.conf /usr/local/apache2/conf/httpd.conf
COPY docker/apache/httpd-ha.conf /usr/local/apache2/conf/extra/httpd-ha.conf
EXPOSE 80 443
