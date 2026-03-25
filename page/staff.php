<?php

//global variable
$page['page'] = 'Staff';
$page['subpage'] = isset($_GET['subpage']) ? $_GET['subpage'] : 'dashboard';

if (isset($_GET['function'])) {
    new ActiveStaff($page);
} else {
    new Staff($page);
}



//the default class
class Staff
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
        include '../views/staff.php';
    }
    function students()
    {
        include '../views/staff.php';
    }
    function payments()
    {
        include '../views/staff.php';
    }
    function reports()
    {
        include '../views/staff.php';
    }
}

class ActiveStaff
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
