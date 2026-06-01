import React, {Component} from 'react';
import {Page as PolarisPage} from '@shopify/polaris'

const Page = SpecificPage => class extends Component {
  constructor(props) {
    super(props);
  }

  render() {
    return (
      <PolarisPage
        title={this.props.title}
        icon={this.props.icon}
      >
        <SpecificPage {...this.props} />
      </PolarisPage>
    );
  }
};
export default Page;