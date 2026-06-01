import React, {Component} from 'react';
import {render} from 'react-dom';
import {BrowserRouter, Route, Switch} from 'react-router-dom';
import routes from '../routes';
import translations from '@shopify/polaris/locales/en.json';
import {AppProvider} from '@shopify/polaris';

import Link from './Link';
import Page from './Page';
import Api from "./Api";

const App = class extends Component {
  constructor(props) {
    super(props);
  }

  render() {
    let props = this.props;

    let allRoutes = routes.map((route, i) => {
      let {component, title, ...routeParams} = route;
      let PageComponent = Page(component);

      return <Route
        key={i}
        {...routeParams}
        render={(match) => {
          return <PageComponent title={title} match={match.match} api={Api} {...props} />}
        }
      />
    });

    return (
      <Switch>
        {allRoutes}
      </Switch>
    );
  }
};


render(
  <BrowserRouter>
    <AppProvider linkComponent={Link} i18n={translations}>
      <App routes={routes} />
    </AppProvider>
  </BrowserRouter>,
  document.getElementById('app')
);