create database if not exists peertutor;
use peertutor;

create table if not exists tutors (
    tutor_id int auto_increment primary key,
    tutor_name varchar(100) not null,
    subject varchar(100) not null,
    availability varchar(150) not null,
    bio text not null
) engine=InnoDB;

create table if not exists session_requests (
    session_id int auto_increment primary key,
    tutor_id int not null,
    student_name varchar(100) not null,
    session_datetime datetime not null,
    topic varchar(200) not null,
    status enum('Pending', 'Accepted', 'Rejected') default 'Pending',
    unique (tutor_id, student_name, session_datetime),
    foreign key (tutor_id) references tutors(tutor_id)
    on delete cascade
) engine=InnoDB;