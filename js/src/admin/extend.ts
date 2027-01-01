import Extend from 'flarum/common/extenders';
import MailHealthPage from './components/MailHealthPage';

export default [new Extend.Admin().page(MailHealthPage)];
