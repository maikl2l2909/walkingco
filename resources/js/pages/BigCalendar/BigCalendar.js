import React, {useCallback, useEffect, useState} from "react";
import {Calendar, momentLocalizer} from "react-big-calendar";
import moment from "moment";
import ModalAddEvent from "../BigCalendar/components/ModalAddEvent";
import BrandsAutocomplete from "../BigCalendar/components/BrandsAutocomplete";
import {Button} from "@shopify/polaris";
import StoresSelect from "./components/StoresSelect";

function BigCalendar ({api}) {
  
  const getCurrentDate = (hours = false) => {
    let currentDate = new Date();
    currentDate = currentDate.getUTCFullYear() + '-' +
      ('00' + (currentDate.getUTCMonth()+1)).slice(-2) + '-' +
      ('00' + currentDate.getUTCDate()).slice(-2);
    
    return currentDate;
  }
  
  const defaultDynamicHeight = 3500;
  
  const defaultEvent = {
    id: 0,
    color: '',
    start: getCurrentDate(),
    title: '',
    vendor_id: [],
    vendors: [],
    store_id: 0,
    sales: 0
  };
  
  const [calendarEvents, setCalendarEvents] = useState([]);
  const [calendarSales, setCalendarSales] = useState([]);
  const [currentEvent, setCurrentEvent] = useState(defaultEvent);
  const [groupCalendarEvents, setGroupCalendarEvents] = useState({});
  const [dynamicHeight, setDynamicHeight] = useState(defaultDynamicHeight);
  const [active, setActive] = useState(false);
  const [params, setParams] = useState({vendorId: false, storeId: false, date: new Date()});
  const [brands, setBrands] = useState([]);
  const [stores, setStores] = useState([]);
  const [isFiltering, setIsFiltering] = useState(true);
  const handleChange = useCallback(() => setActive(!active), [active]);
  const onChangeParams = (value) => {
    setIsFiltering(true);
    setParams(p => ({...p, ...value}))
  }
  const addEventButton = () => {
    setCurrentEvent({
      ...defaultEvent,
      store_id: currentEvent.store_id,
    });
    handleChange();
  }
  const localizer = momentLocalizer(moment);
  
  const fetchCalendarEvents = (params) => {
    api.post(`/api/calendar-events-list`, {params: params}, (err, res) => {
      if (!err) {
        modifyEvents(res);
        setDynamicHeight(1000);
        setGroupCalendarEvents(groupByDate(res))
        setCalendarEvents(res);
        setIsFiltering(false);
      }
    });
  };
  
  const fetchCalendarSales = () => {
    api.post(`/api/calendar-sales`, {params: params}, (err, res) => {
      if (!err) {
        setCalendarSales(res);
      }
    })
  }
  
  const fetchBrands = () => {
    api.post(`/api/calendar-brand-list`, {params: params}, (err, res) => {
      if (!err) {
        setBrands(res);
      }
    });
  }
  
  const fetchStores = () => {
    api.get(`/api/calendar-store-list`, (err, res) => {
      if (!err) {
        setStores(res);
        const store_id = res[0].value;
        setCurrentEvent({
          ...currentEvent,
          store_id: store_id
        });
      }
    })
  }
  
  const handleOnClickEvent = (event) => {
    setCurrentEvent({...event});
    handleChange();
  }
  
  const onSelectSlot = (slotInfo) => {
    if (slotInfo.action === 'doubleClick') {
      const date = slotInfo.start;
      date.setFullYear(date.getFullYear() + 1);
      date.setDate(date.getDate() - 1);
      setCurrentEvent({
        ...defaultEvent,
        store_id: currentEvent.store_id,
        start: moment(slotInfo.start).format('Y-MM-DD')
      });
      handleChange();
    }
  }
  
  const dateTimeToString = (date) => {
    return date.toISOString().slice(0, 16).replace('T', ' ');
  }
  
  const dateLastYear = (date) => {
    date.setFullYear(date.getFullYear() - 1);
    date.setDate(date.getDate() + 1);
    return moment(date).format('Y-MM-DD');
  }
  
  const modifyDateMinusYear = (event) => {
    let dateStart = new Date(event.start);
    event.color = 'grey';
    dateStart.setFullYear(dateStart.getFullYear() + 1);
    dateStart.setDate(dateStart.getDate() - 1);
    event.realDate = event.start;
    event.start = dateStart.toISOString().slice(0, 10);
    event.end = dateStart.toISOString().slice(0, 10);
  }
  
  const modifyEvents = (events) => {
    const date = new Date();
    const d = new Date();
    const todayDateTime = dateTimeToString(date);
    d.setFullYear(d.getFullYear() - 1);
    const lastYearDateTime = dateTimeToString(d);
    events.map((event) => {
      if (event.start >= todayDateTime) {
        event.color = 'green';
      } else if (event.start < todayDateTime && event.start > lastYearDateTime) {
        event.color = 'blue';
      }
      event.end = event.start;
      event.allDay = true;
  
      const realEvent = Object.assign({}, event);
      modifyDateMinusYear(event);
      events.push(realEvent);
    });
  }
  
  const groupByDate = (events) => {
    return events.reduce((acc, cur) => {
      acc[cur.start] = acc[cur.start] || {
        start: cur.start,
        val: []
      };
      acc[cur.start].val.push(cur);
      return acc;
    }, {})
  }
  
  const eventStyleGetter = (event) => {
    var backgroundColor = event.color;
    var style = {
      backgroundColor: backgroundColor,
      borderRadius: '5px',
      opacity: 0.8,
      color: 'white',
      display: 'block',
      fontWeight: 400
    };
    return {
      style: style
    };
  }
  
  useEffect(() => {
    fetchCalendarEvents(params);
    fetchCalendarSales(params);
    fetchBrands(params);
    if (!stores.length) fetchStores();
  }, [params]);
  
  const numberWithCommas = (x) => {
    return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }
  
  function customDateHeader({ date, label}) {
    
    let thisYear = '', lastYear = '';
    let thisYearSale = '', lastYearSale = '', twoYearSale = '';
    const currentDate = moment(date).format('Y-MM-DD');
    const lastYearDate = dateLastYear(date);
    const twoYearDate = dateLastYear(new Date(lastYearDate));
    
    calendarSales.map((calendarSale) => {
      switch (calendarSale.date) {
        case currentDate:
          thisYearSale = calendarSale.sales_value;
          break;
        case lastYearDate:
          lastYearSale = calendarSale.sales_value;
          break;
        case twoYearDate:
          twoYearSale = calendarSale.sales_value;
          break;
      }
    });
  
    const salesThisYearProc = (lastYearSale && thisYearSale) ? Math.round(((thisYearSale / lastYearSale) - 1) * 100) : false;
    const salesLastYearProc = (lastYearSale && twoYearSale) ? Math.round(((lastYearSale / twoYearSale) - 1) * 100) : false;
    thisYear = thisYearSale ? <span>TY: ${numberWithCommas(Math.round(thisYearSale))} {salesThisYearProc ? `(${salesThisYearProc}%)` : ''}</span> : '';
    lastYear = lastYearSale ? <span>LY: ${numberWithCommas(Math.round(lastYearSale))} {salesLastYearProc ? `(${salesLastYearProc}%)` : ''}</span> : '';
    
    if (active) { // turn off scroll when open modal
      $('body').css('overflow', 'hidden');
    } else {
      $('body').css('overflow', 'scroll');
    }
    
    return (
        <div className="header-cell-calendar">
          <div className="group-sales">
            <div className="sales-this-year">{thisYear}</div>
            <div className="sales-last-year">{lastYear}</div>
          </div>
          <div className="header-cell-day">{label}</div>
        </div>
    )
  }
  
  return (
    <div className={isFiltering ? 'filtering' : null}>
      <div className="calendar-filter">
        <StoresSelect
          stores={stores}
          currentEvent={currentEvent}
          setCurrentEvent={setCurrentEvent}
          onChangeParams={onChangeParams}
        />
        <BrandsAutocomplete
          brands={brands}
          onChangeParams={onChangeParams}
          currentEvent={currentEvent}
          setCurrentEvent={setCurrentEvent}
        />
        <Button
          onClick={addEventButton}
          outline
        >Add event
        </Button>
      </div>
      <Calendar
        selectable={true}
        localizer={localizer}
        events={calendarEvents}
        startAccessor="start"
        endAccessor="end"
        style={{ minHeight: dynamicHeight }}
        eventPropGetter={eventStyleGetter}
        onSelectEvent={handleOnClickEvent}
        onSelectSlot={onSelectSlot}
        components={{
          month: {
            dateHeader: customDateHeader
          }
        }}
        onNavigate={(date, view, typeButton) => {
          if (typeButton === 'NEXT' || typeButton === 'PREV' || typeButton === 'TODAY') {
            onChangeParams({date})
            setDynamicHeight(defaultDynamicHeight);
          }
        }}
        onView={(view) => {
          if (view === 'month') {
            onChangeParams(new Date())
            setDynamicHeight(defaultDynamicHeight)
          };
        }}
      />
      <ModalAddEvent
        currentEvent={currentEvent}
        setCurrentEvent={setCurrentEvent}
        brands={brands}
        api={api}
        active={active}
        handleChange={handleChange}
        onChangeParams={onChangeParams}
      />
      <div className={isFiltering ? "preloader-4" : null}>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
        <div></div>
      </div>
    </div>
  );
}

export default BigCalendar;