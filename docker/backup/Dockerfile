# Build context: ./docker (see docker-compose.yml)
FROM alpine:3.22

# mariadb-client: mysqldump; mariadb-connector-c: MySQL 8 auth plugin;
# aws-cli: optional off-site copy to S3; tzdata: schedule in local time.
RUN apk add --no-cache mariadb-client mariadb-connector-c aws-cli tzdata

COPY mysql-client.cnf /etc/my.cnf.d/zz-client.cnf
COPY --chmod=755 backup/backup.sh /usr/local/bin/backup.sh
COPY --chmod=755 backup/entrypoint.sh /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
