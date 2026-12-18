# OpenFastTrace (OFT) traces docs/specs to the code and tests (`make req-trace`).
# No official image exists, so the release JAR runs on a Java 17 JRE.
# Keep 4.12.0 or newer: earlier releases skip `.tsx` and `.jsx` files.
FROM eclipse-temurin:17-jre

ARG OFT_VERSION=4.12.1
ADD --checksum=sha256:c2fada67389e8af202d60c78bf007c8134d3b96a735705d05f52b56993eec529 \
    https://github.com/itsallcode/openfasttrace/releases/download/${OFT_VERSION}/openfasttrace-${OFT_VERSION}.jar \
    /opt/oft/openfasttrace.jar
RUN chmod 0644 /opt/oft/openfasttrace.jar

ENTRYPOINT ["java", "-jar", "/opt/oft/openfasttrace.jar"]
