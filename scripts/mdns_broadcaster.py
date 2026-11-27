"""
mDNS Broadcaster for documents.local
Broadcasts documents.local across the local network using Multicast DNS (RFC 6762),
so any client in the LAN can access http://documents.local without static IP or editing hosts.
"""
import os
import socket
import sys
import time
import traceback

# Fix for pythonw where stdout/stderr are None
if sys.stdout is None:
    sys.stdout = open(os.devnull, 'w')
if sys.stderr is None:
    sys.stderr = open(os.devnull, 'w')

from zeroconf import IPVersion, ServiceInfo, Zeroconf

LOG_FILE = os.path.join(os.path.dirname(__file__), '..', 'storage', 'logs', 'mdns.log')


def log(msg):
    timestamp = time.strftime('%Y-%m-%d %H:%M:%S')
    line = f'[{timestamp}] {msg}\n'
    try:
        with open(LOG_FILE, 'a', encoding='utf-8') as f:
            f.write(line)
    except Exception:
        pass


def get_lan_ips():
    ips = set()
    try:
        hostname = socket.gethostname()
        for ip in socket.gethostbyname_ex(hostname)[2]:
            # Exclude localhost, APIPA, and WSL/Hyper-V virtual switches (172.28.x.x)
            if not ip.startswith('127.') and not ip.startswith('169.254.') and not ip.startswith('172.28.'):
                ips.add(ip)
    except Exception as e:
        log(f'Error getting host ips: {e}')

    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        s.connect(('8.8.8.8', 80))
        outbound = s.getsockname()[0]
        if not outbound.startswith('172.28.'):
            ips.add(outbound)
        s.close()
    except Exception as e:
        log(f'Error getting outbound ip: {e}')

    return list(ips)


def main():
    log('=== Starting mDNS Broadcaster for documents.local ===')
    current_ips = []
    zc = None

    while True:
        try:
            lan_ips = get_lan_ips()
            if lan_ips and set(lan_ips) != set(current_ips):
                if zc:
                    try:
                        zc.unregister_all_services()
                        zc.close()
                    except Exception:
                        pass

                current_ips = lan_ips
                log(f'Broadcasting documents.local on IPs: {current_ips}')

                zc = Zeroconf(ip_version=IPVersion.V4Only)
                addresses = [socket.inet_aton(ip) for ip in current_ips]

                info = ServiceInfo(
                    '_http._tcp.local.',
                    'He Thong Quan Ly Van Ban._http._tcp.local.',
                    addresses=addresses,
                    port=80,
                    properties={'path': '/'},
                    server='documents.local.',
                )
                zc.register_service(info)

            time.sleep(30)
        except KeyboardInterrupt:
            break
        except Exception as e:
            log(f'Exception: {e}\n{traceback.format_exc()}')
            time.sleep(10)

    if zc:
        zc.unregister_all_services()
        zc.close()


if __name__ == '__main__':
    main()
