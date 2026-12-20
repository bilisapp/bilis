# syntax=docker/dockerfile:1

# Build: docker build --build-arg VERSION=1.0.0 -t bilis-probe probe/
# Multi-arch: docker buildx build --platform linux/amd64,linux/arm64 ...
FROM --platform=$BUILDPLATFORM golang:1.26-alpine AS build

ARG VERSION=dev
ARG TARGETOS
ARG TARGETARCH

WORKDIR /src
COPY . .

RUN CGO_ENABLED=0 GOOS=$TARGETOS GOARCH=$TARGETARCH \
    go build -trimpath -ldflags "-s -w -X main.version=${VERSION}" -o /out/bilis-probe .

# distroless/static carries CA certificates and runs as an unprivileged user.
FROM gcr.io/distroless/static:nonroot

COPY --from=build /out/bilis-probe /usr/local/bin/bilis-probe

USER nonroot:nonroot
ENTRYPOINT ["/usr/local/bin/bilis-probe"]
