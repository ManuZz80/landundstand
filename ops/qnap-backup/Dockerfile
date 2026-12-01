FROM debian:trixie-slim AS dependencies
RUN apt-get update && apt-get install -y --no-install-recommends python3 restic rclone rsync openssh-client ca-certificates tzdata libnss-wrapper && \
    ln -s "$(find /usr/lib -name libnss_wrapper.so -print -quit)" /usr/lib/libnss_wrapper.so && \
    rm -rf /var/lib/apt/lists/*
FROM dependencies AS worker
WORKDIR /opt/backup
COPY backup.py restore_audit.py excludes.txt entrypoint.sh ./
RUN chmod 0555 /opt/backup/entrypoint.sh
ENV TZ=Europe/Berlin RESTIC_CACHE_DIR=/state/cache RCLONE_CONFIG=/drive/rclone.conf
ENTRYPOINT ["/opt/backup/entrypoint.sh"]
CMD ["backup"]

FROM worker AS qa
RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server openssh-server && rm -rf /var/lib/apt/lists/*
COPY test.py test_events.py test_restore_audit.py test_update_archive.py test_runtime_identity.py ./
ENTRYPOINT ["timeout","--kill-after=10","900","python3","/opt/backup/test.py"]

