import   socket
SERVER_HOST  = "0.0.0.0"
SERVER_PORT  = 5003
BUFFER_SIZE  = 1024  * 128  
# separator 

SEPARATOR  = "<sep>"
# creation de l'object socket object
s  = socket . socket ()
s . bind (( SERVER_HOST , SERVER_PORT ))
s . setsockopt ( socket . SOL_SOCKET , socket .
SO_REUSEADDR , 1 )
s . listen ( 5 )
print(f"Listening as { SERVER_HOST } : { SERVER_PORT }..." )
client_socket , client_address  = s . accept ()
print (f" { client_address [ 0 ] } : { client_address [ 1 ] } Connected!" ) 
