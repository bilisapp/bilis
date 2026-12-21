package check

import (
	"errors"
	"net/netip"
	"syscall"
)

// ErrAddressNotAllowed is returned at dial time when the resolved address is
// not a public unicast address and private targets are not allowed.
var ErrAddressNotAllowed = errors.New("address not allowed")

var blockedPrefixes = []netip.Prefix{
	netip.MustParsePrefix("0.0.0.0/8"),     // "this network"
	netip.MustParsePrefix("100.64.0.0/10"), // CGNAT
	netip.MustParsePrefix("192.0.0.0/24"),  // IETF protocol assignments
	netip.MustParsePrefix("198.18.0.0/15"), // benchmarking
	netip.MustParsePrefix("240.0.0.0/4"),   // reserved, incl. broadcast
	// Local-use NAT64 (RFC 8215). Refused whole: where the IPv4 address sits
	// depends on the prefix length the network chose, which we cannot know.
	netip.MustParsePrefix("64:ff9b:1::/48"),
}

var nat64 = netip.MustParsePrefix("64:ff9b::/96")

// Disallowed reports whether a probe without allow-private must refuse addr:
// loopback, private (RFC 1918, fc00::/7), link-local (incl. 169.254.169.254),
// unspecified, multicast, CGNAT, local-use NAT64 and a few reserved ranges.
// IPv4-mapped and well-known-prefix NAT64 addresses are judged by the IPv4 address they carry.
func Disallowed(addr netip.Addr) bool {
	if !addr.IsValid() {
		return true
	}

	addr = addr.Unmap()

	if addr.Is6() && nat64.Contains(addr) {
		b := addr.As16()
		addr = netip.AddrFrom4([4]byte{b[12], b[13], b[14], b[15]})
	}

	if addr.IsLoopback() || addr.IsPrivate() || addr.IsUnspecified() ||
		addr.IsLinkLocalUnicast() || addr.IsLinkLocalMulticast() ||
		addr.IsInterfaceLocalMulticast() || addr.IsMulticast() {
		return true
	}

	for _, p := range blockedPrefixes {
		if p.Contains(addr) {
			return true
		}
	}

	return false
}

// dialControl runs after DNS resolution, on the exact address about to be
// connected, so it covers redirects and DNS rebinding alike.
func dialControl(_, address string, _ syscall.RawConn) error {
	ap, err := netip.ParseAddrPort(address)
	if err != nil || Disallowed(ap.Addr()) {
		return ErrAddressNotAllowed
	}

	return nil
}
