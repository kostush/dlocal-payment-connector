up:
	./run-docker.sh
ps:
	docker-compose ps
rm:
	docker-compose rm
logs:
	docker-compose logs -f
kill:
	docker-compose kill
exec:
	./exec-php.sh
exec-php:
	./exec-php.sh
exec-nginx:
	docker-compose exec dlocal.nginx sh
