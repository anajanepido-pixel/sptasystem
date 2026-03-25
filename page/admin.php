<?php

//global variable
$page['page'] = 'Admin';
$page['subpage'] = isset($_GET['subpage']) ? $_GET['subpage'] : 'dashboard';

if (isset($_GET['function'])) {
    new ActiveAdmin($page);
} else {
    new Admin($page);
}



//the default class
class Admin
{
    //encapsulatio
    private $page = '';
    private $subpage = '';

    //constructor
    function __construct($page)
    {
        $this->page = $page['page']; //assigned the property value
        $this->subpage = $page['subpage']; //assigned the property value

        //run the method/behaviour
        $this->{$page['subpage']}();
    }

    function dashboard()
    {
        include '../views/admin.php';
    }
    function user()
    {
        include '../views/admin.php';
    }
    function students()
    {
        include '../views/admin.php';
    }
    function settings()
    {
        include '../views/admin.php';
    }
    function reports()
    {
        include '../views/admin.php';
    }
}

class ActiveAdmin
{

    private $page = '';
    private $subpage = '';
    protected $contactModel = '';

    //constructor
    function __construct($page)
    {
        $this->page = $page['page']; //assigned the property value
        $this->subpage = $page['subpage']; //assigned the property value

        //$this->contactModel = new contactModel(); //instance/object

        //run the method/behaviour
        $this->{$_GET['function']}();
    }
}
